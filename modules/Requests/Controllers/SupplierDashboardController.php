<?php

namespace Modules\Requests\Controllers;

use App\Controllers\BaseController;
use App\Modules\PublicPage;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Requests\Services\SupplierDashboard;
use Modules\Requests\Services\SupplierLink;

/** Everything that a company asked to one supplier, opened by a signed address and without an account. */
class SupplierDashboardController extends BaseController implements PublicPage
{
    use OpensByLink;

    public function show(string $publicId, string $signature): string
    {
        $request = SupplierLink::findDashboard($publicId, $signature) ?? throw PageNotFoundException::forPageNotFound();

        return $this->inCompany($request, function () use ($request): string {
            $this->keepPrivate();

            return view('Modules\Requests\Views\dashboard', [
                'title' => lang('Requests.supplier_dashboard'),
                'company' => $request['company'],
            ] + (new SupplierDashboard($request))->blocks());
        });
    }
}
