<?php

namespace Modules\Passports\Controllers;

use App\Modules\ModuleCompanies;
use App\Services\TeamEmails;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\ProductModel;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Models\SubmissionModel;
use Modules\Passports\Models\VersionModel;
use Modules\Passports\Services\PassportContent;
use Modules\Passports\Services\QrCode;
use Modules\Passports\Services\Registry\Submissions;
use Modules\Traceability\Models\BatchModel;
use Modules\Traceability\Models\ItemModel;

/** Draft, review, approval and publication. While a new version is prepared, the published one stays on the page. */
class PassportsController extends RecordsController
{
    protected const MODULE = 'passports';
    protected const AREA = 'passports';
    protected const MODEL = PassportModel::class;

    private const LETTERS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    protected function fields(): array
    {
        return [
            'name' => ['readonly' => true, 'list' => true],
            'product_id' => [
                'type' => 'select',
                'model' => ProductModel::class,
                'options' => $this->choices(ProductModel::class, 'name'),
                'required' => true,
            ],
            'batch_id' => [
                'type' => 'select',
                'model' => BatchModel::class,
                'options' => $this->choices(BatchModel::class, 'code'),
                'note' => 'batch_help',
            ],
            'serial' => ['max' => 100, 'separate' => true, 'note' => 'serial_help'],
            'granularity' => [
                'type' => 'select',
                'options' => $this->labels('granularity', ['model', 'batch', 'item']),
                'readonly' => true,
                'list' => true,
            ],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['draft', 'review', 'approved', 'published', 'withdrawn']),
                'readonly' => true,
                'list' => true,
            ],
            'current_version' => ['readonly' => true, 'list' => true],
        ];
    }

    protected function table(array $rows): array
    {
        return ['open' => site_url($this->path())] + parent::table($rows);
    }

    public function rows(array $rows): array
    {
        $ids = array_filter(array_column($rows, 'item_id'));
        $serials = $ids === [] ? [] : array_column(model(ItemModel::class, false)->whereIn('id', $ids)->findAll(), 'serial', 'id');

        return array_map(static fn (array $row): array => $row + ['serial' => $serials[$row['item_id']] ?? ''], $rows);
    }

    protected function compare(array $input): array
    {
        $batch = $input['batch_id'] === '' ? null : model(BatchModel::class, false)->find((int) $input['batch_id']);
        if ($batch && (string) $batch['product_id'] !== $input['product_id']) {
            return ['batch_id' => $this->text('batch_other_product')];
        }

        return $input['serial'] !== '' && !$this->item($input) ? ['serial' => $this->text('serial_not_found')] : [];
    }

    protected function repeated(array $input, ?int $id, array $parent): array
    {
        $old = $id === null ? null : model(PassportModel::class, false)->find($id);
        // The code may already be printed on this product.
        if ($old && (model(VersionModel::class, false)->where('passport_id', $id)->countAllResults() > 0 || $old['status'] !== 'draft')) {
            return ['product_id' => $this->text('passport_fixed')];
        }
        $same = model(PassportModel::class, false)->where('subject', $this->subject($input));
        if ($id !== null) {
            $same->where('id !=', $id);
        }

        return $same->countAllResults() > 0 ? ['product_id' => $this->text('passport_exists')] : [];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $item = $this->item($input);
        $product = model(ProductModel::class, false)->find((int) $input['product_id']);
        $batch = $item['batch_id'] ?? $row['batch_id'];
        $code = $batch ? model(BatchModel::class, false)->find($batch)['code'] : null;
        $row = [
            'batch_id' => $batch,
            'item_id' => $item['id'] ?? null,
            'granularity' => $item ? 'item' : ($batch ? 'batch' : 'model'),
            'subject' => $this->subject($input),
            'name' => mb_substr(implode(' · ', array_filter([$product['name'], $code, $item['serial'] ?? null])), 0, 255),
        ] + $row;
        if ($id === null) {
            $uid = '';
            while (strlen($uid) < 22) {
                $uid .= self::LETTERS[random_int(0, 61)];
            }
            $row += [
                'uid' => $uid,
                'upi' => service('domains')->url('p/' . $uid, service('tenantContext')->clientId()),
                'status' => 'draft',
            ];
        }

        return $row;
    }

    protected function more(array $row): string
    {
        $versions = model(VersionModel::class, false)->where('passport_id', $row['id'])->orderBy('version', 'DESC')->findAll();
        $published = array_values(array_filter($versions, static fn (array $version): bool => (int) $version['version'] === (int) $row['current_version']));
        $content = PassportContent::of($row);
        $url = site_url('passports/passports/' . $row['id']);
        $actions = [];
        if (auth_can('passports.passports.update') && in_array($row['status'], ['draft', 'published', 'withdrawn'], true)) {
            $actions[] = [$url . '/submit', $this->text($versions ? 'submit_version' : 'submit_review'), 'primary', 'bi-send'];
        }
        if (auth_can('passports.approvals.update')) {
            $steps = match ($row['status']) {
                'review' => [['approve', 'success', 'bi-check-lg'], ['reject', 'outline-danger', 'bi-x-lg']],
                'approved' => [['publish', 'success', 'bi-globe'], ['reject', 'outline-danger', 'bi-x-lg']],
                'published' => [['withdraw', 'outline-danger', 'bi-slash-circle']],
                default => [],
            };
            foreach ($steps as [$step, $color, $icon]) {
                $actions[] = ["{$url}/{$step}", $this->text('do_' . $step), $color, $icon];
            }
        }

        return view('Modules\Passports\Views\passport', [
            'url' => $url,
            'passport' => $row,
            'versions' => $versions,
            'actions' => $actions,
            'blocking' => $content['blocking'],
            'without_schema' => $content['schema'] === null,
            'changed' => $published !== [] && $content['checksum'] !== $published[0]['checksum'],
            'qr' => (new QrCode($row['upi']))->svg(),
        ], ['saveData' => false]) . ($row['current_version'] === null ? '' : $this->registry($row, $url));
    }

    public function submit(int $id)
    {
        $page = 'passports/passports/' . $id;
        $passport = model(PassportModel::class, false)->find($id);
        if (!$passport || !in_array($passport['status'], ['draft', 'published', 'withdrawn'], true)) {
            return $this->refuse($page, $this->text('wrong_step'));
        }
        if ($problem = $this->problem(PassportContent::of($passport))) {
            return $this->refuse($page, $problem);
        }
        $this->move($passport, 'review', ['submitted_by' => auth_user()['id'] ?? null]);
        $users = ModuleCompanies::usersWho('passports.approvals.update');
        TeamEmails::send($users, 'passport.review', ['passport_name' => esc($passport['name'])], $page);
        service('notifications')->notify(
            $users,
            'Passports.notice_review',
            [$passport['name']],
            $page,
            'bi-qr-code',
        );

        return $this->done($page, lang('Catalog.saved'));
    }

    public function decide(int $id, string $step)
    {
        $page = 'passports/passports/' . $id;
        $passport = model(PassportModel::class, false)->find($id);
        $allowed = ['approve' => ['review'], 'reject' => ['review', 'approved'], 'publish' => ['approved'], 'withdraw' => ['published']];
        if (!$passport || !in_array($passport['status'], $allowed[$step], true)) {
            return $this->refuse($page, $this->text('wrong_step'));
        }
        $db = db_connect();
        $db->transException(true)->transStart();
        $problem = match ($step) {
            'approve' => $this->approve($passport),
            'publish' => $this->publish($passport),
            // What was published before is still on the page, so the passport goes back to that.
            'reject' => $this->move($passport, $passport['current_version'] ? 'published' : 'draft'),
            'withdraw' => $this->move($passport, 'withdrawn'),
        };
        $db->transComplete();
        if ($problem === null && in_array($step, ['publish', 'withdraw'], true)) {
            // After the publication is safe, so the registry can never stop it.
            (new Submissions())->queue(model(PassportModel::class, false)->find($id));
        }
        $author = (int) $passport['submitted_by'];
        if ($problem === null && $author > 0 && $author !== (int) (auth_user()['id'] ?? 0)) {
            $message = lang('Passports.notice_' . $step, [$passport['name']], TeamEmails::locale());
            TeamEmails::send([$author], 'passport.decided', ['message' => esc($message)], $page);
            service('notifications')->notify([$author], 'Passports.notice_' . $step, [$passport['name']], $page, 'bi-qr-code');
        }

        return $problem === null ? $this->done($page, lang('Catalog.saved')) : $this->refuse($page, $problem);
    }

    /** Sends again what the registry refused or did not answer. */
    public function resend(int $id, int $submissionId)
    {
        $page = 'passports/passports/' . $id;
        $submission = model(SubmissionModel::class, false)->where('passport_id', $id)->find($submissionId);
        if (!$submission) {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        $status = (new Submissions())->send($submission);

        return $this->done($page, $this->text('registry_' . $status), $status !== 'accepted');
    }

    /** Image for the label. */
    public function qr(int $id, string $type)
    {
        $passport = model(PassportModel::class, false)->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $code = new QrCode($passport['upi']);

        return $this->response->download("qr-{$passport['uid']}.{$type}", $type === 'svg' ? $code->svg() : $code->png());
    }

    public function delete(int $id)
    {
        if (model(VersionModel::class, false)->where('passport_id', $id)->countAllResults() > 0) {
            return $this->refuse('passports/passports', $this->text('passport_fixed'));
        }

        return parent::delete($id);
    }

    private function registry(array $passport, string $url): string
    {
        return view('Modules\Passports\Views\registry', [
            'url' => $url,
            'submissions' => model(SubmissionModel::class, false)->where('passport_id', $passport['id'])->orderBy('id', 'DESC')->findAll(20),
            'simulated' => (new Submissions())->isSimulated(),
            'can' => auth_can('passports.approvals.update'),
        ], ['saveData' => false]);
    }

    private function approve(array $passport): ?string
    {
        // The data may have changed since it was sent for review.
        $content = PassportContent::of($passport);
        if ($problem = $this->problem($content)) {
            return $problem;
        }
        $last = model(VersionModel::class, false)->where('passport_id', $passport['id'])->orderBy('version', 'DESC')->first();
        model(VersionModel::class, false)->insert([
            'passport_id' => $passport['id'],
            'version' => (int) ($last['version'] ?? 0) + 1,
            'schema_id' => $content['schema']['id'],
            'payload' => PassportContent::encode($content['payload']),
            'checksum' => $content['checksum'],
            'approved_by' => auth_user()['id'] ?? null,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->move($passport, 'approved');
    }

    private function publish(array $passport): ?string
    {
        $version = model(VersionModel::class, false)->where('passport_id', $passport['id'])->orderBy('version', 'DESC')->first();
        model(VersionModel::class, false)->update($version['id'], [
            'published_by' => auth_user()['id'] ?? null,
            'published_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->move($passport, 'published', ['current_version' => $version['version']]);
    }

    private function move(array $passport, string $status, array $more = []): null
    {
        model(PassportModel::class, false)->update($passport['id'], ['status' => $status] + $more);

        return null;
    }

    private function problem(array $content): ?string
    {
        return match (true) {
            $content['schema'] === null => $this->text('no_schema'),
            $content['blocking'] > 0 => $this->text('blocked', [$content['blocking']]),
            default => null,
        };
    }

    /** The piece with the serial number written, if it is of this product and batch. */
    private function item(array $input): ?array
    {
        $item = $input['serial'] === '' ? null : model(ItemModel::class, false)->where('serial', $input['serial'])->first();
        $batch = $item ? model(BatchModel::class, false)->find($item['batch_id']) : null;

        return $batch && (string) $batch['product_id'] === $input['product_id'] && in_array($input['batch_id'], ['', (string) $batch['id']], true)
            ? $item
            : null;
    }

    private function subject(array $input): string
    {
        $item = $this->item($input);

        return $item ? "item:{$item['id']}" : ($input['batch_id'] !== '' ? "batch:{$input['batch_id']}" : "model:{$input['product_id']}");
    }
}
