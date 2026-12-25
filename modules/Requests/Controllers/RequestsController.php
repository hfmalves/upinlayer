<?php

namespace Modules\Requests\Controllers;

use App\Services\TeamEmails;
use Config\App;
use Modules\Catalog\Controllers\RecordsController;
use Modules\Catalog\Models\SupplierModel;
use Modules\Evidence\Models\DocumentModel;
use Modules\Evidence\Models\LinkModel;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\Questions;
use Modules\Requests\Services\SupplierLink;

class RequestsController extends RecordsController
{
    protected const MODULE = 'requests';
    protected const AREA = 'requests';
    protected const MODEL = RequestModel::class;
    protected const LABEL = 'title';
    protected const PARTS = [ItemsController::class];

    protected function path(): string
    {
        return 'requests';
    }

    protected function fields(): array
    {
        $locales = config(App::class)->supportedLocales;

        return [
            'title' => ['max' => 150, 'required' => true, 'list' => true],
            'supplier_id' => [
                'type' => 'select',
                'model' => SupplierModel::class,
                'options' => $this->choices(SupplierModel::class, 'legal_name'),
                'required' => true,
                'list' => true,
            ],
            'email' => ['max' => 254, 'required' => true, 'rules' => ['valid_email'], 'list' => true],
            'locale' => [
                'type' => 'select',
                'options' => array_combine($locales, array_map(static fn (string $code): string => lang('auth.languages.' . $code), $locales)),
                'required' => true,
                'default' => 'pt',
            ],
            'due_date' => ['type' => 'date', 'required' => true, 'rules' => ['valid_date[Y-m-d]'], 'list' => true],
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['draft', 'sent', 'submitted', 'closed']),
                'readonly' => true,
                'list' => true,
            ],
            'message' => ['type' => 'textarea', 'max' => 2000, 'wide' => true],
        ];
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $old = $id === null ? null : model(RequestModel::class, false)->find($id);
        if (!$old) {
            return $row + ['status' => 'draft', 'public_id' => bin2hex(random_bytes(16))];
        }

        // The link that another person received stops working.
        return $row + ($old['email'] === $row['email'] ? [] : ['public_id' => bin2hex(random_bytes(16)), 'status' => 'draft', 'sent_at' => null]);
    }

    protected function more(array $row): string
    {
        $url = site_url('requests/' . $row['id']);
        $items = model(ItemModel::class, false)->where('request_id', $row['id'])->orderBy('id')->findAll();
        $can = auth_can('requests.requests.update');
        $actions = [];
        if ($can && $items !== []) {
            $actions[] = [$url . '/send', $this->text($row['sent_at'] ? 'send_again' : 'send'), 'primary', 'bi-send'];
        }
        if ($can && $row['status'] !== 'draft') {
            $actions[] = [$url . '/dashboard', $this->text('send_dashboard'), 'outline-primary', 'bi-speedometer2'];
        }
        if ($can && $row['status'] !== 'closed' && $row['sent_at']) {
            $actions[] = [$url . '/close', $this->text('close'), 'outline-secondary', 'bi-lock'];
        }

        return view('Modules\Requests\Views\request', [
            'url' => $url,
            'request' => $row,
            'link' => $can && in_array($row['status'], ['sent', 'submitted'], true) ? SupplierLink::url($row) : null,
            'dashboard' => $can && $row['status'] !== 'draft' ? SupplierLink::dashboardUrl($row) : null,
            'answers' => array_filter($items, static fn (array $item): bool => $item['answer'] !== null || $item['file_uuid'] !== null),
            'questions' => new Questions(),
            'actions' => $actions,
            'can' => $can,
        ], ['saveData' => false]);
    }

    public function send(int $id)
    {
        $page = 'requests/' . $id;
        $request = model(RequestModel::class, false)->find($id);
        if (!$request || model(ItemModel::class, false)->where('request_id', $id)->countAllResults() === 0) {
            return $this->refuse($page, $this->text('needs_items'));
        }
        // The link only opens after it is sent.
        model(RequestModel::class, false)->update($id, ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s'), 'reminded_at' => null]);

        return SupplierLink::email($request, 'supplier.request')
            ? $this->done($page, $this->text('sent'))
            : $this->done($page, $this->text('not_sent'), true);
    }

    /** Sends the supplier the address with all its requests. */
    public function dashboard(int $id)
    {
        $page = 'requests/' . $id;
        $request = model(RequestModel::class, false)->find($id);
        if (!$request || $request['status'] === 'draft') {
            return $this->refuse($page, $this->text('send_first'));
        }

        return SupplierLink::email($request, 'supplier.dashboard')
            ? $this->done($page, $this->text('dashboard_sent'))
            : $this->done($page, $this->text('not_sent'), true);
    }

    public function close(int $id)
    {
        if (model(RequestModel::class, false)->find($id)) {
            model(RequestModel::class, false)->update($id, ['status' => 'closed']);
        }

        return $this->done('requests/' . $id, lang('Catalog.saved'));
    }

    /** Accepts an answer, which goes to the product and to the evidence, or gives it back to the supplier. */
    public function review(int $id, int $itemId, string $decision)
    {
        $page = 'requests/' . $id;
        $request = model(RequestModel::class, false)->find($id);
        $item = $request ? model(ItemModel::class, false)->where('request_id', $id)->find($itemId) : null;
        if (!$item || $item['status'] !== 'answered') {
            return $this->refuse($page, lang('Catalog.not_found'));
        }
        if ($decision === 'return') {
            $note = $this->request->getPost('note');
            model(ItemModel::class, false)->update($itemId, [
                'status' => 'returned',
                'note' => is_string($note) ? mb_substr(trim($note), 0, 500) : null,
            ]);
            // The supplier can answer again with the same link.
            model(RequestModel::class, false)->update($id, ['status' => 'sent']);

            return $this->reviewed($page, $request);
        }
        if ($item['product_id'] && $item['field'] && (string) $item['answer'] !== '') {
            if (!auth_can('catalog.products.update')) {
                return $this->refuse($page, $this->text('no_permission'));
            }
            $errors = (new Questions())->apply($item);
            if ($errors !== []) {
                return $this->refuse($page, implode(' ', $errors));
            }
        }
        if ($item['file_uuid']) {
            $this->keepProof($request, $item);
        }
        model(ItemModel::class, false)->update($itemId, ['status' => 'accepted', 'note' => null]);

        return $this->reviewed($page, $request);
    }

    /** The supplier gets one email when the last answer is reviewed, and not one for each answer. */
    private function reviewed(string $page, array $request)
    {
        $items = model(ItemModel::class, false)->where('request_id', $request['id'])->orderBy('id')->findAll();
        $statuses = array_column($items, 'status');
        $returned = array_filter($items, static fn (array $item): bool => $item['status'] === 'returned');
        if (in_array('answered', $statuses, true) || ($returned === [] && array_unique($statuses) !== ['accepted'])) {
            return $this->done($page, lang('Catalog.saved'));
        }
        $sent = $returned === []
            ? SupplierLink::email($request, 'supplier.accepted')
            : SupplierLink::email($request, 'supplier.returned', ['items' => TeamEmails::list(array_map(
                static fn (array $item): string => $item['question'] . ($item['note'] ? ' — ' . $item['note'] : ''),
                $returned,
            ))]);

        return $this->done($page, $this->text($sent ? 'supplier_told' : 'supplier_not_told'), !$sent);
    }

    /** The document waits for whoever approves the evidence. */
    private function keepProof(array $request, array $item): void
    {
        $document = model(DocumentModel::class, false)->insert([
            'name' => mb_substr($item['question'], 0, 190),
            'type' => 'other',
            'supplier_id' => $request['supplier_id'],
            'expires_at' => $item['expires_at'],
            'file_uuid' => $item['file_uuid'],
            'file_name' => $item['file_name'],
            'status' => 'pending',
        ]);
        model(LinkModel::class, false)->insert([
            'document_id' => $document,
            'target_type' => $item['product_id'] ? 'product' : 'supplier',
            'target_id' => $item['product_id'] ?? $request['supplier_id'],
            'field' => $item['product_id'] && $item['field'] ? 'product.' . $item['field'] : null,
        ]);
    }
}
