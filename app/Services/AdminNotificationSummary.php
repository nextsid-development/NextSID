<?php

namespace App\Services;

use App\Models\ResidentServiceAccount;
use App\Models\ResidentServiceMessage;
use App\Models\ResidentServiceRequest;
use App\Models\User;
use App\Models\VillageModule;
use App\Models\WebComment;
use Illuminate\Support\Facades\Schema;

class AdminNotificationSummary
{
    /**
     * @return array<int, array{label: string, description: string, url: string, icon: string, count: int}>
     */
    public function forUser(User $user, string $adminPath): array
    {
        if ($user->isPreviewAccount()) {
            return [];
        }

        $adminPath = rtrim($adminPath, '/');
        $notifications = [];
        $modulesTableExists = Schema::hasTable('village_modules');

        if (
            $user->hasGroupPermission('admin-web')
            && $this->moduleEnabled('admin-web', $modulesTableExists)
            && Schema::hasTable('web_comments')
        ) {
            $this->addIfPending($notifications, [
                'label' => 'Komentar menunggu moderasi',
                'description' => 'Tinjau komentar warga sebelum ditampilkan.',
                'url' => $adminPath.'/admin-web/komentar?status=pending',
                'icon' => 'message',
            ], WebComment::query()
                ->whereNull('parent_id')
                ->where('status', WebComment::STATUS_PENDING)
                ->count());
        }

        if (
            $user->hasGroupPermission('layanan-surat')
            && $this->moduleEnabled('layanan-surat', $modulesTableExists)
            && Schema::hasTable('resident_service_requests')
        ) {
            $this->addIfPending($notifications, [
                'label' => 'Permohonan surat menunggu pemeriksaan',
                'description' => 'Periksa permohonan surat yang dikirim warga.',
                'url' => $adminPath.'/permohonan-surat?status='.ResidentServiceRequest::UNDER_REVIEW,
                'icon' => 'mail',
            ], ResidentServiceRequest::query()
                ->where('status', ResidentServiceRequest::UNDER_REVIEW)
                ->count());

            $this->addIfPending($notifications, [
                'label' => 'Surat menunggu tanda tangan',
                'description' => 'Lanjutkan permohonan yang sudah diperiksa.',
                'url' => $adminPath.'/permohonan-surat?status='.ResidentServiceRequest::AWAITING_SIGNATURE,
                'icon' => 'mail',
            ], ResidentServiceRequest::query()
                ->where('status', ResidentServiceRequest::AWAITING_SIGNATURE)
                ->count());
        }

        if (
            $user->isVillageAdministrator()
            && $user->hasGroupPermission('layanan-mandiri')
            && $this->moduleEnabled('layanan-mandiri', $modulesTableExists)
        ) {
            if (Schema::hasTable('resident_service_accounts')) {
                $this->addIfPending($notifications, [
                    'label' => 'Pendaftar layanan mandiri',
                    'description' => 'Periksa pendaftaran akun warga.',
                    'url' => $adminPath.'/pendaftar-layanan-mandiri?status=pending',
                    'icon' => 'user-plus',
                ], ResidentServiceAccount::query()
                    ->where('status', 'pending')
                    ->count());
            }

            if (Schema::hasTable('resident_service_messages')) {
                $this->addIfPending($notifications, [
                    'label' => 'Pesan warga belum dibaca',
                    'description' => 'Buka kotak pesan untuk menanggapi warga.',
                    'url' => $adminPath.'/kotak-pesan?status=unread',
                    'icon' => 'message',
                ], ResidentServiceMessage::query()
                    ->where('sender_type', ResidentServiceMessage::SENDER_RESIDENT)
                    ->where('is_read', false)
                    ->where('is_archived', false)
                    ->count());
            }
        }

        return $notifications;
    }

    /**
     * @param  array<int, array{label: string, description: string, url: string, icon: string, count: int}>  $notifications
     * @param  array{label: string, description: string, url: string, icon: string}  $notification
     */
    private function addIfPending(array &$notifications, array $notification, int $count): void
    {
        if ($count > 0) {
            $notifications[] = [...$notification, 'count' => $count];
        }
    }

    private function moduleEnabled(string $key, bool $modulesTableExists): bool
    {
        if (! $modulesTableExists) {
            return true;
        }

        $module = VillageModule::query()->find($key);

        return $module === null || ($module->is_available && $module->is_enabled);
    }
}
