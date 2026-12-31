<?php

namespace App\Http\Controllers;

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const ROLE_LABELS = [
        'sales_executive' => 'Sales Executive',
        'sales_manager' => 'Sales Manager',
        'sales_admin' => 'Sales Admin',
        'admin' => 'Admin',
        'director' => 'Director',
        'finance' => 'Finance',
    ];

    /**
     * @var list<string>
     */
    private const PIPELINE_STATUSES = [
        'submitted',
        'approved',
        'sent',
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->getRoleNames()->first() ?? 'user';

        $canViewAll = $user->can('viewAll', Quotation::class);

        $quotationQuery = Quotation::query()
            ->where('is_latest', true)
            ->when(
                ! $canViewAll,
                fn (Builder $query) => $query->where('created_by', $user->id),
            );

        $statusCounts = (clone $quotationQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $countFor = fn (QuotationStatus $status): int => (int) ($statusCounts[$status->value] ?? 0);

        $pipelineValue = (clone $quotationQuery)
            ->whereIn('status', self::PIPELINE_STATUSES)
            ->selectRaw('COALESCE(SUM(grand_total), 0) as aggregate')
            ->value('aggregate');

        $workspaceDefinition = $this->workspaceDefinition($role);

        $workspaceItems = $workspaceDefinition['statuses'] === []
            ? collect()
            : (clone $quotationQuery)
                ->with('customer')
                ->whereIn('status', $workspaceDefinition['statuses'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get()
                ->map(fn (Quotation $quotation) => $this->quotationRow($quotation));

        $workspaceTotal = $workspaceDefinition['statuses'] === []
            ? 0
            : (clone $quotationQuery)
                ->whereIn('status', $workspaceDefinition['statuses'])
                ->count();

        $recent = (clone $quotationQuery)
            ->with('customer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Quotation $quotation) => $this->quotationRow($quotation))
            ->values();

        return Inertia::render('dashboard', [
            'role' => $role,
            'roleLabel' => self::ROLE_LABELS[$role] ?? 'Pengguna',
            'canCreateQuotations' => $user->can('create', Quotation::class),
            'summary' => [
                'total_quotations' => (int) $statusCounts->sum(),
                'draft' => $countFor(QuotationStatus::Draft),
                'submitted' => $countFor(QuotationStatus::Submitted),
                'approved' => $countFor(QuotationStatus::Approved),
                'sent' => $countFor(QuotationStatus::Sent),
                'accepted' => $countFor(QuotationStatus::Accepted),
                'rejected' => $countFor(QuotationStatus::Rejected),
                'declined' => $countFor(QuotationStatus::Declined),
                'expired' => $countFor(QuotationStatus::Expired),
                'pipeline_value' => (string) ($pipelineValue ?? '0'),
                'customers' => $this->customerCount($user),
                'products_active' => $user->checkPermissionTo('products.view')
                    ? Product::query()->where('is_active', true)->count()
                    : null,
                'users_active' => $user->checkPermissionTo('users.manage')
                    ? User::query()->where('is_active', true)->count()
                    : null,
                'users_inactive' => $user->checkPermissionTo('users.manage')
                    ? User::query()->where('is_active', false)->count()
                    : null,
            ],
            'workspace' => [
                'title' => $workspaceDefinition['title'],
                'description' => $workspaceDefinition['description'],
                'total' => $workspaceTotal,
                'items' => $workspaceItems->values(),
            ],
            'recent' => $recent,
        ]);
    }

    /**
     * @return array{title: string, description: string, statuses: list<string>}
     */
    private function workspaceDefinition(string $role): array
    {
        return match ($role) {
            'sales_executive', 'sales_admin' => [
                'title' => 'Perlu ditindaklanjuti',
                'description' => 'Draft yang belum dikirim, quotation yang ditolak untuk direvisi, dan quotation terkirim yang menunggu jawaban.',
                'statuses' => [
                    QuotationStatus::Draft->value,
                    QuotationStatus::Rejected->value,
                    QuotationStatus::Sent->value,
                ],
            ],
            'sales_manager' => [
                'title' => 'Antrean approval',
                'description' => 'Quotation yang sudah dikirim dan menunggu persetujuan Anda.',
                'statuses' => [QuotationStatus::Submitted->value],
            ],
            'admin' => [
                'title' => 'Antrean approval',
                'description' => 'Quotation yang menunggu persetujuan beserta ringkasan akun tim.',
                'statuses' => [QuotationStatus::Submitted->value],
            ],
            'director', 'finance' => [
                'title' => 'Siap diekspor',
                'description' => 'Quotation yang sudah disetujui atau dikirim dan siap diunduh PDF-nya.',
                'statuses' => [
                    QuotationStatus::Approved->value,
                    QuotationStatus::Sent->value,
                ],
            ],
            default => [
                'title' => 'Perlu ditindaklanjuti',
                'description' => 'Quotation yang perlu Anda periksa.',
                'statuses' => [],
            ],
        };
    }

    private function customerCount(User $user): ?int
    {
        if ($user->checkPermissionTo('customers.view.all')) {
            return Customer::query()->count();
        }

        if ($user->checkPermissionTo('customers.view.own')) {
            return Customer::query()
                ->where('sales_owner_id', $user->id)
                ->count();
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function quotationRow(Quotation $quotation): array
    {
        return [
            'uuid' => $quotation->uuid,
            'quotation_number' => $quotation->quotation_number,
            'customer_name' => $quotation->customer?->company_name,
            'quotation_date' => $quotation->quotation_date->toDateString(),
            'status' => $quotation->status->value,
            'status_label' => $quotation->status->label(),
            'grand_total' => $quotation->grand_total,
            'revision_number' => $quotation->revision_number,
        ];
    }
}
