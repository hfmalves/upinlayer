<?php

namespace Modules\Passports\Controllers;

use App\Models\TenantModel;
use Modules\Catalog\Controllers\RecordsController;
use Modules\Passports\Models\LabelModel;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Services\Labels;

/** Own formats of labels, and the printing of many at once. */
class LabelsController extends RecordsController
{
    protected const MODULE = 'passports';
    protected const AREA = 'labels';
    protected const MODEL = LabelModel::class;

    private const STATUS = ['published', 'approved', 'review', 'draft'];
    private const PASSPORTS_PER_PAGE = 50;
    private const MAX_PASSPORTS = 500;
    private const MAX_LABELS = 2000;

    protected function fields(): array
    {
        $size = ['max' => 7, 'decimal' => true, 'required' => true, 'rules' => ['regex_match[/\A\d{1,3}(\.\d{1,2})?\z/]']];
        $sheet = ['default' => '0', 'when' => ['paper', array_keys(Labels::PAPERS)]] + array_diff_key($size, ['required' => 1]);
        $shown = ['type' => 'select', 'options' => ['1' => lang('Catalog.yes'), '0' => lang('Catalog.no')], 'required' => true];

        return [
            'name' => ['max' => 150, 'required' => true, 'unique' => true, 'list' => true],
            'paper' => ['type' => 'select', 'options' => $this->labels('paper', ['roll', ...array_keys(Labels::PAPERS)]), 'required' => true, 'default' => 'roll', 'list' => true],
            'width' => $size + ['default' => '50', 'list' => true],
            'height' => $size + ['default' => '30', 'list' => true],
            'margin_top' => $sheet,
            'margin_left' => $sheet,
            'gap_x' => $sheet,
            'gap_y' => $sheet,
            'qr_size' => $size + ['default' => '24', 'note' => 'qr_size_help'],
            'font_size' => $size + ['default' => '7'],
            'show_name' => $shown + ['default' => '1'],
            'show_sku' => $shown + ['default' => '1'],
            'show_batch' => $shown + ['default' => '1'],
            'show_price' => $shown + ['default' => '0'],
            'show_company' => $shown + ['default' => '0'],
            'text' => ['max' => 255, 'wide' => true, 'note' => 'label_text_help'],
        ];
    }

    protected function compare(array $input): array
    {
        $errors = [];
        if ((float) $input['qr_size'] < Labels::MIN_QR || (float) $input['qr_size'] > min((float) $input['width'], (float) $input['height'])) {
            $errors['qr_size'] = $this->text('qr_size_wrong', [Labels::MIN_QR]);
        }
        if ((float) $input['font_size'] < 3 || (float) $input['font_size'] > 40) {
            $errors['font_size'] = lang('Common.check_field', [$this->text('font_size')]);
        }
        if (min(Labels::grid(array_map(static fn (string $value): string => $value === '' ? '0' : $value, $input))) < 1) {
            $errors['width'] = $this->text('label_too_big');
        }

        return $errors;
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        foreach (['margin_top', 'margin_left', 'gap_x', 'gap_y'] as $name) {
            $row[$name] = $input['paper'] === 'roll' || $input[$name] === '' ? 0 : $input[$name];
        }

        return $row;
    }

    /** Choice of the passports to print. */
    public function choose(): string
    {
        $records = $this->chosen();
        $passports = $records->orderBy('id', 'DESC')->paginate(self::PASSPORTS_PER_PAGE);

        return view('Modules\Passports\Views\labels', [
            'title' => $this->text('print_labels'),
            'passports' => $passports,
            'pager' => $records->pager,
            'filters' => $this->filters(),
            'statuses' => $this->labels('status', self::STATUS),
            'formats' => array_map(static fn (array $format): string => $format['name'], Labels::all()),
            'limit' => self::MAX_PASSPORTS,
        ]);
    }

    /** The labels alone, ready for the printer. */
    public function print()
    {
        $format = Labels::all()[(string) $this->asked('format')] ?? null;
        $ids = $this->request->getGet('ids');
        $ids = is_array($ids) ? array_filter(array_map(intval(...), array_filter($ids, is_string(...)))) : [];
        $all = $this->asked('all') === '1';
        if ($format === null || (!$all && $ids === [])) {
            return redirect()->to(site_url('passports/labels/print'))->with('error', $this->text('choose_passports'));
        }
        $records = $all ? $this->chosen() : model(PassportModel::class, false)->whereIn('id', array_slice($ids, 0, self::MAX_PASSPORTS));
        $passports = $records->where('status !=', 'withdrawn')->orderBy('id', 'DESC')->findAll(self::MAX_PASSPORTS + 1);
        $copies = max(1, min(self::MAX_LABELS, (int) $this->asked('copies')));
        if (count($passports) > self::MAX_PASSPORTS || count($passports) * $copies > self::MAX_LABELS) {
            return redirect()->to(site_url('passports/labels/print'))->with('error', $this->text('too_many_labels', [self::MAX_PASSPORTS, self::MAX_LABELS]));
        }
        helper('platform');
        [$columns, $rows] = Labels::grid($format);
        $company = db_connect()->table('clients')->select('name')->where('id', service('tenantContext')->clientId())->get()->getRowArray();

        return view('Modules\Passports\Views\print', [
            'format' => $format,
            'columns' => $columns,
            'paper' => Labels::PAPERS[$format['paper']] ?? [(float) $format['width'], (float) $format['height']],
            'perPage' => $columns * $rows,
            'copies' => $copies,
            // Labels already used in the first sheet.
            'skip' => max(0, min($columns * $rows - 1, (int) $this->asked('skip'))),
            'labels' => Labels::of($passports, $format, $company['name']),
        ]);
    }

    /** The passports of the filters. What was withdrawn is never printed. */
    private function chosen(): TenantModel
    {
        ['q' => $search, 'status' => $status] = $this->filters();
        $records = model(PassportModel::class, false)->where('status !=', 'withdrawn');
        if ($search !== '') {
            // like() does not escape % and _ by itself.
            $records->like('name', db_connect()->escapeLikeString($search));
        }

        return $status === '' ? $records : $records->where('status', $status);
    }

    /** @return array{q: string, status: string} */
    private function filters(): array
    {
        $status = $this->asked('status');

        return ['q' => mb_substr(trim($this->asked('q')), 0, 100), 'status' => in_array($status, self::STATUS, true) ? $status : ''];
    }

    private function asked(string $name): string
    {
        $value = $this->request->getGet($name);

        return is_string($value) ? $value : '';
    }
}
