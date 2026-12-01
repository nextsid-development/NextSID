<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AttendanceAdminController;
use App\Http\Controllers\Admin\CandidateVoterController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\ImageOptimizationController;
use App\Http\Controllers\Admin\InfoSystemController;
use App\Http\Controllers\Admin\IssuedLetterController;
use App\Http\Controllers\Admin\LetterFormatController;
use App\Http\Controllers\Admin\PopulationLogController;
use App\Http\Controllers\Admin\PopulationRecapController;
use App\Http\Controllers\Admin\PopulationStatisticController;
use App\Http\Controllers\Admin\QrCodeController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\ResidentServiceAdminController;
use App\Http\Controllers\Admin\ResidentServiceMessageAdminController;
use App\Http\Controllers\Admin\ResidentServiceRequestAdminController;
use App\Http\Controllers\Admin\ResidentServiceTypeController;
use App\Http\Controllers\Admin\TenantManagementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserGroupController;
use App\Http\Controllers\Admin\VillageApplicationSettingController;
use App\Http\Controllers\Admin\VillageDatabaseController;
use App\Http\Controllers\Admin\VillageIdentityController;
use App\Http\Controllers\Admin\VillageMapController;
use App\Http\Controllers\Admin\VillageModuleController;
use App\Http\Controllers\Admin\VillageOfficialController;
use App\Http\Controllers\Admin\VillageOrganizationController;
use App\Http\Controllers\Admin\VillageRecordController;
use App\Http\Controllers\Admin\VillageStatusController;
use App\Http\Controllers\Admin\WebArticleController;
use App\Http\Controllers\Admin\WebCategoryController;
use App\Http\Controllers\Admin\WebCommentController;
use App\Http\Controllers\Admin\WebGalleryController;
use App\Http\Controllers\Admin\WebMenuController;
use App\Http\Controllers\Admin\WebSiteSettingController;
use App\Http\Controllers\Admin\WebSliderController;
use App\Http\Controllers\Admin\WebSocialLinkController;
use App\Http\Controllers\Admin\WebThemeController;
use App\Http\Controllers\Admin\WebTickerController;
use App\Http\Controllers\Admin\WebVisitorController;
use App\Http\Controllers\Admin\WebWidgetController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PublicDevelopmentController;
use App\Http\Controllers\PublicInformationController;
use App\Http\Controllers\PublicLapakController;
use App\Http\Controllers\PublicSearchController;
use App\Http\Controllers\PublicWebCommentController;
use App\Http\Controllers\PublicWebGalleryController;
use App\Http\Controllers\PublicWebpImageController;
use App\Http\Controllers\ResidentServiceController;
use App\Http\Middleware\EnsureAdminGroupPermission;
use App\Http\Middleware\EnsureResidentServiceAccount;
use App\Http\Middleware\EnsureResidentServiceEnabled;
use App\Http\Middleware\EnsureVillageAdmin;
use App\Http\Middleware\EnsureVillageAdministrator;
use App\Http\Middleware\EnsureVillageModuleEnabled;
use App\Http\Middleware\EnsureVillagePublicSiteEnabled;
use App\Http\Middleware\TrackVillageVisit;
use App\Models\Family;
use App\Models\Resident;
use App\Models\VillageModule;
use App\Models\VillageOfficial;
use App\Models\VillageRecord;
use App\Models\VillageTheme;
use App\Models\WebArticle;
use App\Models\WebGalleryAlbum;
use App\Models\WebSiteSetting;
use App\Models\WebWidget;
use App\Services\PublicSmartInsights;
use App\Services\PublicWebSliderContent;
use App\Services\UpcomingIndonesianCelebration;
use App\Services\VillagePwaIcon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

$renderVillagePortal = function (Request $request) {
    $publicPath = rtrim((string) $request->attributes->get('village_home_path'), '/');
    $previewMode = $request->user()?->isPreviewAccount() ?? false;
    $siteSetting = Schema::hasTable('web_site_settings')
        ? WebSiteSetting::query()->find(1)
        : null;
    $themeOptions = Schema::hasTable('village_themes')
        ? (VillageTheme::query()->where('slug', 'nextsid-ui')->first()?->options ?? [])
        : [];
    $eventBannerEnabled = (bool) ($themeOptions['event_banner_enabled'] ?? true);
    $lapakModule = Schema::hasTable('village_modules')
        ? VillageModule::query()->find('lapak')
        : null;
    $lapakEnabled = $lapakModule === null || ($lapakModule->is_available && $lapakModule->is_enabled);
    $quickCatalog = config('public-superapp');
    $selectedKeys = $siteSetting?->quick_shortcuts ?: array_keys($quickCatalog);
    $priorityKeys = array_slice(array_keys($quickCatalog), 0, 11);
    $selectedKeys = array_values(array_unique([...$priorityKeys, ...$selectedKeys]));
    $visibleCount = min(9, max(4, (int) ($siteSetting?->quick_visible_count ?? 9)));
    $quickShortcuts = collect($selectedKeys)
        ->map(function (string $key) use ($quickCatalog, $publicPath): ?array {
            if (! isset($quickCatalog[$key])) {
                return null;
            }

            $item = $quickCatalog[$key];
            $href = (string) $item['href'];
            $item['href'] = str_starts_with($href, '/')
                ? ($href === '/' ? ($publicPath ?: '/') : $publicPath.$href)
                : $href;

            return $item;
        })
        ->filter()
        ->values();

    return view('dashboard', [
        'village' => $request->attributes->get('village'),
        'previewMode' => $previewMode,
        'lapakEnabled' => $lapakEnabled,
        'smartInsightData' => $previewMode ? null : app(PublicSmartInsights::class)->summary(
            $request->attributes->get('village', []),
            $publicPath,
            (string) $request->attributes->get('admin_path', '/admin'),
            $lapakEnabled,
        ),
        'slides' => ($siteSetting?->hero_mode !== 'static' && $siteSetting?->hero_enabled !== false)
            ? app(PublicWebSliderContent::class)->slides($publicPath)
            : [],
        'heroStaticImage' => $siteSetting?->hero_static_image_path,
        'heroEnabled' => (bool) ($siteSetting?->hero_enabled ?? true),
        'eventBannerEnabled' => $eventBannerEnabled,
        'eventBanner' => $eventBannerEnabled ? app(UpcomingIndonesianCelebration::class)->next() : null,
        'eventBannerImage' => $themeOptions['event_banner_image_path'] ?? null,
        'quickShortcuts' => $quickShortcuts,
        'quickVisibleCount' => $visibleCount,
        'officials' => Schema::hasTable('village_officials')
            ? VillageOfficial::query()->with('resident')->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect(),
        'officialSliderSettings' => Schema::hasTable('web_widgets')
            ? (WebWidget::query()->where('widget_key', 'aparatur_desa')->first()?->settings ?? [])
            : [],
        'articles' => Schema::hasTable('web_articles') && Schema::hasTable('web_categories')
            ? WebArticle::query()
                ->with('category')
                ->where('status', WebArticle::STATUS_PUBLISHED)
                ->where('published_at', '<=', now())
                ->whereHas('category', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('is_featured')
                ->latest('published_at')
                ->paginate(10, ['*'], 'berita_page')
                ->withQueryString()
            : collect(),
        'financeYears' => ! $previewMode && Schema::hasTable('village_records')
            ? VillageRecord::query()
                ->where('record_type', 'finance-apbdes')
                ->where('is_active', true)
                ->orderByDesc('record_date')
                ->orderBy('sort_order')
                ->get()
                ->groupBy(fn (VillageRecord $record): int => (int) ($record->metadata['year'] ?? 0))
                ->sortKeysDesc()
            : collect(),
        'lapakProducts' => Schema::hasTable('village_records')
            ? VillageRecord::query()
                ->with('resident:id,name,status')
                ->where('record_type', 'lapak-product')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderByDesc('record_date')
                ->limit(5)
                ->get()
            : collect(),
        'developments' => Schema::hasTable('village_records')
            ? VillageRecord::query()
                ->where('record_type', 'development-activity')
                ->where('is_active', true)
                ->orderByDesc('record_date')
                ->orderBy('sort_order')
                ->limit(3)
                ->get()
            : collect(),
        'galleries' => Schema::hasTable('web_gallery_albums') && Schema::hasTable('web_gallery_images')
            ? WebGalleryAlbum::query()
                ->where('is_active', true)
                ->with('coverImage')
                ->withCount('activeImages')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->limit(6)
                ->get()
            : collect(),
        'populationStats' => ! $previewMode && Schema::hasTable('residents')
            ? [
                'total' => Resident::query()->where('status', 'active')->count(),
                'men' => Resident::query()->where('status', 'active')->where('gender', 'L')->count(),
                'women' => Resident::query()->where('status', 'active')->where('gender', 'P')->count(),
                'families' => Schema::hasTable('families') ? Family::query()->count() : 0,
            ]
            : ['total' => 0, 'men' => 0, 'women' => 0, 'families' => 0],
    ]);
};

Route::get('/artikel', [WebArticleController::class, 'publicIndex'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
Route::get('/media/webp/{image}', PublicWebpImageController::class)
    ->where('image', '[A-Za-z0-9_-]+');
Route::get('/cari', [PublicSearchController::class, 'index'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
Route::get('/lapak', [PublicLapakController::class, 'index'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, EnsureVillageModuleEnabled::class, TrackVillageVisit::class]);
Route::get('/lapak/{record}', [PublicLapakController::class, 'show'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, EnsureVillageModuleEnabled::class, TrackVillageVisit::class])
    ->whereNumber('record');
Route::get('/pembangunan', [PublicDevelopmentController::class, 'index'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
Route::get('/artikel/{slug}', [WebArticleController::class, 'publicShow'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
    ->where('slug', '[A-Za-z0-9-]+');
Route::post('/artikel/{slug}/komentar', [PublicWebCommentController::class, 'store'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, 'throttle:5,1'])
    ->where('slug', '[A-Za-z0-9-]+');
Route::get('/galeri', [PublicWebGalleryController::class, 'index'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
Route::get('/galeri/{slug}', [PublicWebGalleryController::class, 'show'])
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
    ->where('slug', '[A-Za-z0-9-]+');

$registerPublicInformationRoutes = function (): void {
    foreach ([
        '/profil-desa' => 'profil-desa',
        '/lembaga' => 'lembaga',
        '/kontak' => 'kontak',
        '/data-wilayah' => 'data-wilayah',
        '/data-statistik/golongan-darah' => 'golongan-darah',
        '/peraturan-desa' => 'peraturan-desa',
        '/data-dpt' => 'data-dpt',
        '/pengaduan' => 'pengaduan',
        '/status-sdgs' => 'status-sdgs',
        '/status-idm' => 'status-idm',
        '/peta' => 'peta',
        '/informasi-publik' => 'informasi-publik',
        '/inventaris' => 'inventaris',
    ] as $path => $pageKey) {
        Route::get($path, [PublicInformationController::class, 'show'])
            ->defaults('pageKey', $pageKey)
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
    }
};
$registerPublicInformationRoutes();

Route::get('/pemerintahan', fn (Request $request) => redirect()->to(
    rtrim((string) $request->attributes->get('village_home_path'), '/').'/#aparatur-heading'
))->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);

Route::get('/', $renderVillagePortal)
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
    ->name('home');

$registerAdminRoutes = function (string $prefix): void {
    Route::prefix($prefix)->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'create']);
        Route::post('/login', [AdminAuthController::class, 'store']);
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->middleware(EnsureVillageAdmin::class);

        Route::middleware([
            EnsureVillageAdmin::class,
            EnsureVillageModuleEnabled::class,
            EnsureAdminGroupPermission::class,
        ])->group(function (): void {
            Route::get('/', AdminDashboardController::class);
            Route::get('/qrcode', [QrCodeController::class, 'index']);
            Route::get('/kehadiran', [AttendanceAdminController::class, 'index']);
            Route::get('/jam-kerja', [AttendanceAdminController::class, 'settings']);
            Route::put('/jam-kerja', [AttendanceAdminController::class, 'updateSchedules']);
            Route::get('/hari-libur', fn (Request $request) => redirect()->to($request->attributes->get('admin_path').'/jam-kerja#hari-libur'));
            Route::post('/hari-libur', [AttendanceAdminController::class, 'storeHoliday']);
            Route::delete('/hari-libur/{holiday}', [AttendanceAdminController::class, 'destroyHoliday'])->whereNumber('holiday');
            Route::post('/jam-kerja/perangkat', [AttendanceAdminController::class, 'storeTrustedIp']);
            Route::delete('/jam-kerja/perangkat/{device}', [AttendanceAdminController::class, 'destroyTrustedIp'])->whereNumber('device');
            Route::get('/rekapitulasi-kehadiran', [AttendanceAdminController::class, 'index']);
            Route::middleware(EnsureVillageAdministrator::class)->group(function (): void {
                Route::get('/pengguna', [UserController::class, 'index']);
                Route::get('/pengguna/create', [UserController::class, 'create']);
                Route::post('/pengguna', [UserController::class, 'store']);
                Route::get('/pengguna/{user}/edit', [UserController::class, 'edit']);
                Route::put('/pengguna/{user}', [UserController::class, 'update']);
                Route::get('/tenants', [TenantManagementController::class, 'index']);
                Route::post('/tenants', [TenantManagementController::class, 'store'])->middleware('throttle:5,1');
                Route::post('/tenants/platform-access', [TenantManagementController::class, 'initializePlatformPassword'])
                    ->middleware('throttle:5,1');
                Route::get('/modul', [VillageModuleController::class, 'index']);
                Route::patch('/modul/{module}', [VillageModuleController::class, 'update']);
                Route::get('/database', [VillageDatabaseController::class, 'index']);
                Route::get('/database/cadangan', [VillageDatabaseController::class, 'backup']);
                Route::get('/pengaturan-grup', [UserGroupController::class, 'index']);
                Route::get('/pengaturan-grup/create', [UserGroupController::class, 'create']);
                Route::post('/pengaturan-grup', [UserGroupController::class, 'store']);
                Route::get('/pengaturan-grup/{group}/edit', [UserGroupController::class, 'edit']);
                Route::put('/pengaturan-grup/{group}', [UserGroupController::class, 'update']);
                Route::delete('/pengaturan-grup/{group}', [UserGroupController::class, 'destroy']);
                Route::get('/info-sistem', [InfoSystemController::class, 'index']);
                Route::get('/aplikasi', [VillageApplicationSettingController::class, 'edit']);
                Route::put('/aplikasi', [VillageApplicationSettingController::class, 'update']);
                Route::get('/optimasi-gambar', [ImageOptimizationController::class, 'index']);
                Route::post('/optimasi-gambar/{token}/optimize', [ImageOptimizationController::class, 'optimize'])
                    ->where('token', '[a-f0-9]{64}');
                Route::post('/optimasi-gambar/{token}/restore', [ImageOptimizationController::class, 'restore'])
                    ->where('token', '[a-f0-9]{64}');
                Route::get('/identitas-desa', [VillageIdentityController::class, 'index']);
                Route::get('/identitas-desa/edit', [VillageIdentityController::class, 'edit']);
                Route::put('/identitas-desa', [VillageIdentityController::class, 'update']);
                Route::get('/identitas-desa/lokasi-kantor', [VillageIdentityController::class, 'officeLocation']);
                Route::put('/identitas-desa/lokasi-kantor', [VillageIdentityController::class, 'updateOfficeLocation']);
                Route::get('/identitas-desa/peta-wilayah', [VillageIdentityController::class, 'villageBoundary']);
                Route::put('/identitas-desa/peta-wilayah', [VillageIdentityController::class, 'updateVillageBoundary']);
                Route::delete('/identitas-desa/peta-wilayah', [VillageIdentityController::class, 'clearVillageBoundary']);
                Route::get('/pemetaan/pengaturan', [VillageMapController::class, 'settings']);
                Route::put('/pemetaan/pengaturan', [VillageMapController::class, 'updateSettings']);
                Route::put('/status-desa/idm/tahun', [VillageStatusController::class, 'saveIdmYear']);
                Route::post('/status-desa/{type}/refresh', [VillageStatusController::class, 'refresh'])
                    ->where('type', 'idm|sdgs');
            });
            Route::get('/admin-web/kategori', [WebCategoryController::class, 'index']);
            Route::get('/admin-web/kategori/create', [WebCategoryController::class, 'create']);
            Route::post('/admin-web/kategori', [WebCategoryController::class, 'store']);
            Route::get('/admin-web/kategori/{category}/edit', [WebCategoryController::class, 'edit']);
            Route::put('/admin-web/kategori/{category}', [WebCategoryController::class, 'update']);
            Route::delete('/admin-web/kategori/{category}', [WebCategoryController::class, 'destroy']);
            Route::get('/admin-web/komentar', [WebCommentController::class, 'index']);
            Route::get('/admin-web/komentar/{comment}/edit', [WebCommentController::class, 'edit']);
            Route::put('/admin-web/komentar/{comment}', [WebCommentController::class, 'update']);
            Route::get('/admin-web/komentar/{comment}', [WebCommentController::class, 'show']);
            Route::post('/admin-web/komentar/{comment}/balas', [WebCommentController::class, 'reply']);
            Route::patch('/admin-web/komentar/{comment}/status', [WebCommentController::class, 'updateStatus']);
            Route::delete('/admin-web/komentar/{comment}', [WebCommentController::class, 'destroy']);
            Route::get('/admin-web/pengunjung', [WebVisitorController::class, 'index']);
            Route::get('/admin-web/pengaturan', [WebSiteSettingController::class, 'edit']);
            Route::put('/admin-web/pengaturan', [WebSiteSettingController::class, 'update']);
            Route::get('/admin-web/tema', [WebThemeController::class, 'index']);
            Route::get('/admin-web/tema/{theme}/pengaturan', [WebThemeController::class, 'settings']);
            Route::put('/admin-web/tema/{theme}/pengaturan', [WebThemeController::class, 'updateSettings']);
            Route::middleware(EnsureVillageAdministrator::class)->group(function (): void {
                Route::get('/admin-web/tema/unggah', [WebThemeController::class, 'uploadForm']);
                Route::post('/admin-web/tema/unggah', [WebThemeController::class, 'upload']);
                Route::post('/admin-web/tema/pindai', [WebThemeController::class, 'scan']);
                Route::patch('/admin-web/tema/{theme}/aktifkan', [WebThemeController::class, 'activate']);
                Route::delete('/admin-web/tema/{theme}', [WebThemeController::class, 'destroy']);
            });
            Route::get('/admin-web/menu', [WebMenuController::class, 'index']);
            Route::get('/admin-web/menu/create', [WebMenuController::class, 'create']);
            Route::post('/admin-web/menu', [WebMenuController::class, 'store']);
            Route::get('/admin-web/menu/{item}/edit', [WebMenuController::class, 'edit']);
            Route::put('/admin-web/menu/{item}', [WebMenuController::class, 'update']);
            Route::delete('/admin-web/menu/{item}', [WebMenuController::class, 'destroy']);
            Route::get('/admin-web/media-sosial', [WebSocialLinkController::class, 'index']);
            Route::get('/admin-web/media-sosial/create', [WebSocialLinkController::class, 'create']);
            Route::post('/admin-web/media-sosial', [WebSocialLinkController::class, 'store']);
            Route::get('/admin-web/media-sosial/{link}/edit', [WebSocialLinkController::class, 'edit']);
            Route::put('/admin-web/media-sosial/{link}', [WebSocialLinkController::class, 'update']);
            Route::delete('/admin-web/media-sosial/{link}', [WebSocialLinkController::class, 'destroy']);
            Route::get('/admin-web/teks-berjalan', [WebTickerController::class, 'index']);
            Route::get('/admin-web/teks-berjalan/create', [WebTickerController::class, 'create']);
            Route::post('/admin-web/teks-berjalan', [WebTickerController::class, 'store']);
            Route::get('/admin-web/teks-berjalan/{ticker}/edit', [WebTickerController::class, 'edit']);
            Route::put('/admin-web/teks-berjalan/{ticker}', [WebTickerController::class, 'update']);
            Route::delete('/admin-web/teks-berjalan/{ticker}', [WebTickerController::class, 'destroy']);
            Route::get('/admin-web/galeri', [WebGalleryController::class, 'index']);
            Route::get('/admin-web/galeri/create', [WebGalleryController::class, 'create']);
            Route::post('/admin-web/galeri', [WebGalleryController::class, 'store']);
            Route::get('/admin-web/galeri/{album}/foto/create', [WebGalleryController::class, 'createImage']);
            Route::post('/admin-web/galeri/{album}/foto', [WebGalleryController::class, 'storeImage']);
            Route::get('/admin-web/galeri/{album}/foto/{image}/edit', [WebGalleryController::class, 'editImage']);
            Route::put('/admin-web/galeri/{album}/foto/{image}', [WebGalleryController::class, 'updateImage']);
            Route::delete('/admin-web/galeri/{album}/foto/{image}', [WebGalleryController::class, 'destroyImage']);
            Route::get('/admin-web/galeri/{album}/foto', [WebGalleryController::class, 'images']);
            Route::get('/admin-web/galeri/{album}/edit', [WebGalleryController::class, 'edit']);
            Route::put('/admin-web/galeri/{album}', [WebGalleryController::class, 'update']);
            Route::delete('/admin-web/galeri/{album}', [WebGalleryController::class, 'destroy']);
            Route::get('/admin-web/slider', [WebSliderController::class, 'index']);
            Route::put('/admin-web/slider', [WebSliderController::class, 'update']);
            Route::get('/admin-web/widget', [WebWidgetController::class, 'index']);
            Route::get('/admin-web/widget/create', [WebWidgetController::class, 'create']);
            Route::post('/admin-web/widget', [WebWidgetController::class, 'store']);
            Route::get('/admin-web/widget/{widget}/edit', [WebWidgetController::class, 'edit']);
            Route::put('/admin-web/widget/{widget}', [WebWidgetController::class, 'update']);
            Route::delete('/admin-web/widget/{widget}', [WebWidgetController::class, 'destroy']);
            Route::patch('/admin-web/widget/{widget}/status', [WebWidgetController::class, 'updateStatus']);
            Route::patch('/admin-web/widget/{widget}/order', [WebWidgetController::class, 'updateOrder']);
            Route::patch('/admin-web/widget/order', [WebWidgetController::class, 'reorder']);
            Route::get('/admin-web/widget/{widget}/settings', [WebWidgetController::class, 'settings']);
            Route::put('/admin-web/widget/{widget}/settings', [WebWidgetController::class, 'updateSettings']);
            Route::get('/admin-web/artikel', [WebArticleController::class, 'index']);
            Route::get('/admin-web/artikel/create', [WebArticleController::class, 'create']);
            Route::post('/admin-web/artikel', [WebArticleController::class, 'store']);
            Route::get('/admin-web/artikel/{article}/edit', [WebArticleController::class, 'edit']);
            Route::put('/admin-web/artikel/{article}', [WebArticleController::class, 'update']);
            Route::delete('/admin-web/artikel/{article}', [WebArticleController::class, 'destroy']);
            Route::get('/buku-administrasi/rekapitulasi-penduduk', PopulationRecapController::class);
            Route::get('/status-desa', [VillageStatusController::class, 'index']);
            Route::get('/pemetaan/peta', [VillageMapController::class, 'map']);
            Route::get('/pemetaan/{type}', [VillageMapController::class, 'features'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::get('/pemetaan/{type}/create', [VillageMapController::class, 'createFeature'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::post('/pemetaan/{type}', [VillageMapController::class, 'storeFeature'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::get('/pemetaan/{type}/{feature}/edit', [VillageMapController::class, 'editFeature'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::put('/pemetaan/{type}/{feature}', [VillageMapController::class, 'updateFeature'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::delete('/pemetaan/{type}/{feature}', [VillageMapController::class, 'deleteFeature'])
                ->where('type', 'rencana|titik|garis|jalur|area|poligon');
            Route::get('/pemerintahan-desa', [VillageOfficialController::class, 'index']);
            Route::get('/pemerintahan-desa/create', [VillageOfficialController::class, 'create']);
            Route::post('/pemerintahan-desa', [VillageOfficialController::class, 'store']);
            Route::put('/pemerintahan-desa/pengaturan-slider', [VillageOfficialController::class, 'updateSliderSettings']);
            Route::get('/pemerintahan-desa/{official}/edit', [VillageOfficialController::class, 'edit']);
            Route::put('/pemerintahan-desa/{official}', [VillageOfficialController::class, 'update']);
            Route::delete('/pemerintahan-desa/{official}', [VillageOfficialController::class, 'destroy']);
            Route::get('/penduduk', [ResidentController::class, 'index']);
            Route::get('/penduduk/cari', [ResidentController::class, 'search']);
            Route::get('/penduduk/impor', [ResidentController::class, 'importForm']);
            Route::post('/penduduk/impor', [ResidentController::class, 'import']);
            Route::get('/penduduk/ekspor', [ResidentController::class, 'export']);
            Route::get('/penduduk/create', [ResidentController::class, 'create']);
            Route::post('/penduduk', [ResidentController::class, 'store']);
            Route::get('/penduduk/{resident}/edit', [ResidentController::class, 'edit']);
            Route::put('/penduduk/{resident}', [ResidentController::class, 'update']);
            Route::get('/calon-pemilih', [CandidateVoterController::class, 'index']);
            Route::get('/statistik-kependudukan', [PopulationStatisticController::class, 'index']);
            Route::get('/laporan-bulanan', fn (Request $request) => app(PopulationStatisticController::class)->index($request));
            Route::get('/laporan-kelompok-rentan', fn (Request $request) => app(PopulationStatisticController::class)->index($request));
            Route::get('/laporan-penduduk', fn (Request $request) => app(PopulationStatisticController::class)->index($request));
            Route::get('/log-penduduk', [PopulationLogController::class, 'index']);
            Route::get('/lembaga-desa', [VillageOrganizationController::class, 'institutions']);
            Route::post('/lembaga-desa', [VillageOrganizationController::class, 'storeInstitution']);
            Route::put('/lembaga-desa/{institution}', [VillageOrganizationController::class, 'updateInstitution']);
            Route::delete('/lembaga-desa/{institution}', [VillageOrganizationController::class, 'destroyInstitution']);
            Route::get('/kategori-lembaga', [VillageOrganizationController::class, 'institutionCategories']);
            Route::post('/kategori-lembaga', [VillageOrganizationController::class, 'storeInstitutionCategory']);
            Route::delete('/kategori-lembaga/{category}', [VillageOrganizationController::class, 'destroyInstitutionCategory']);
            Route::get('/kelompok', [VillageOrganizationController::class, 'residentGroups']);
            Route::post('/kelompok', [VillageOrganizationController::class, 'storeResidentGroup']);
            Route::get('/kategori-kelompok', [VillageOrganizationController::class, 'groupCategories']);
            Route::post('/kategori-kelompok', [VillageOrganizationController::class, 'storeGroupCategory']);
            Route::get('/data-suplemen', [VillageOrganizationController::class, 'supplements']);
            Route::post('/data-suplemen', [VillageOrganizationController::class, 'storeSupplement']);
            Route::get('/data-suplemen/{supplement}', [VillageOrganizationController::class, 'supplementMembers']);
            Route::post('/data-suplemen/{supplement}/anggota', [VillageOrganizationController::class, 'attachSupplementMember']);
            Route::delete('/data-suplemen/{supplement}/anggota/{resident}', [VillageOrganizationController::class, 'detachSupplementMember']);

            $recordRoutes = [
                '/pengaturan-surat' => 'letter-setting',
                '/klasifikasi-surat' => 'letter-classification',
                '/daftar-persyaratan' => 'letter-requirement',
                '/informasi-publik' => 'public-information',
                '/surat-masuk' => 'incoming-letter',
                '/surat-keluar' => 'outgoing-letter',
                '/inventaris' => 'inventory',
                '/produk-hukum' => 'legal-product',
                '/stunting' => 'stunting',
                '/vaksin' => 'vaccine',
                '/pendataan-kesehatan' => 'health-data',
                '/pemantauan-kesehatan' => 'health-monitoring',
                '/pengaduan-kehadiran' => 'attendance-complaint',
                '/alasan-keluar' => 'attendance-reason',
                '/administrasi-umum' => 'administration-general',
                '/administrasi-penduduk' => 'administration-population',
                '/administrasi-pembangunan' => 'administration-development',
                '/arsip-desa' => 'administration-archive',
                '/buku-ekspedisi' => 'administration-expedition',
                '/buku-lembaran-dan-berita-desa' => 'administration-leaflet',
                '/buku-tanah-kas-desa' => 'land-cash',
                '/buku-tanah-di-desa' => 'land-village',
                '/buku-inventaris-desa' => 'administration-assets',
                '/buku-mutasi-penduduk' => 'population-mutation',
                '/buku-penduduk-sementara' => 'temporary-population',
                '/buku-ktp-dan-kk' => 'identity-book',
                '/buku-rencana-kerja-pembangunan' => 'development-plan',
                '/bumindes-kegiatan-pembangunan' => 'development-activity',
                '/kader-pemberdayaan-masyarakat' => 'community-cadre',
                '/buku-hasil-pembangunan' => 'development-result',
                '/daftar-anjungan' => 'kiosk-list',
                '/menu-anjungan' => 'kiosk-menu',
                '/pengaturan-anjungan' => 'kiosk-setting',
                '/data-tamu' => 'guest-data',
                '/data-kepuasan' => 'guest-satisfaction',
                '/data-pertanyaan' => 'guest-question',
                '/data-keperluan' => 'guest-purpose',
                '/apbdes' => 'finance-apbdes',
                '/keuangan/impor' => 'finance-import',
                '/keuangan/laporan' => 'finance-report',
                '/keuangan/input' => 'finance-input',
                '/keuangan/laporan-manual' => 'finance-manual-report',
                '/keuangan/laporan-apbdes' => 'finance-apbdes-report',
                '/analisis/kategori' => 'analysis-category',
                '/analisis/indikator' => 'analysis-indicator',
                '/analisis/klasifikasi' => 'analysis-classification',
                '/analisis/periode' => 'analysis-period',
                '/analisis/respon' => 'analysis-response',
                '/analisis/laporan' => 'analysis-report',
                '/analisis/statistik-jawaban' => 'analysis-statistic',
                '/analisis/master' => 'analysis-master',
                '/bantuan/program' => 'assistance-program',
                '/bantuan/peserta' => 'assistance-participant',
                '/pertanahan/persil' => 'land-parcel',
                '/pertanahan/c-desa' => 'land-cdesa',
                '/pertanahan/pembangunan' => 'land-development',
                '/lapak/kategori' => 'lapak-category',
                '/lapak/produk' => 'lapak-product',
                '/lapak/pelapak' => 'lapak-seller',
                '/pengaduan' => 'complaint',
                '/dtks' => 'dtks',
                '/hubung-warga/kirim-pesan' => 'contact-message',
                '/hubung-warga/daftar-kontak' => 'contact-list',
                '/hubung-warga/grup-kontak' => 'contact-group',
            ];

            foreach ($recordRoutes as $path => $type) {
                Route::get($path, fn (Request $request) => app(VillageRecordController::class)->index($request, $type));
                if ($type === 'finance-apbdes') {
                    Route::get($path.'/create', [VillageRecordController::class, 'createFinance']);
                    Route::get($path.'/{record}/edit', [VillageRecordController::class, 'editFinance']);
                    Route::put($path.'/{record}', fn (Request $request, VillageRecord $record) => app(VillageRecordController::class)->update($request, $type, $record));
                }
                if ($type === 'lapak-product') {
                    Route::get($path.'/penduduk/cari', [VillageRecordController::class, 'searchLapakResidents']);
                    Route::get($path.'/create', [VillageRecordController::class, 'createLapakProduct']);
                    Route::get($path.'/{record}/edit', [VillageRecordController::class, 'editLapakProduct']);
                    Route::put($path.'/{record}', fn (Request $request, VillageRecord $record) => app(VillageRecordController::class)->update($request, $type, $record));
                }
                if ($type === 'development-activity') {
                    Route::get($path.'/create', [VillageRecordController::class, 'createDevelopment']);
                    Route::get($path.'/{record}/edit', [VillageRecordController::class, 'editDevelopment']);
                    Route::put($path.'/{record}', fn (Request $request, VillageRecord $record) => app(VillageRecordController::class)->update($request, $type, $record));
                }
                Route::post($path, fn (Request $request) => app(VillageRecordController::class)->store($request, $type));
                Route::delete($path.'/{record}', fn (Request $request, VillageRecord $record) => app(VillageRecordController::class)->destroy($type, $record));
            }

            Route::middleware(EnsureVillageAdministrator::class)->group(function (): void {
                Route::get('/pendaftar-layanan-mandiri', [ResidentServiceAdminController::class, 'index']);
                Route::get('/pendaftar-layanan-mandiri/{account}', [ResidentServiceAdminController::class, 'show']);
                Route::get('/pendaftar-layanan-mandiri/{account}/dokumen/{document}', [ResidentServiceAdminController::class, 'proof'])
                    ->where('document', 'ktp|kk|selfie');
                Route::patch('/pendaftar-layanan-mandiri/{account}', [ResidentServiceAdminController::class, 'review']);
                Route::get('/pengaturan-layanan-mandiri', [ResidentServiceAdminController::class, 'editSettings']);
                Route::put('/pengaturan-layanan-mandiri', [ResidentServiceAdminController::class, 'updateSettings']);
                Route::get('/jenis-layanan-surat', [ResidentServiceTypeController::class, 'index']);
                Route::get('/jenis-layanan-surat/create', [ResidentServiceTypeController::class, 'create']);
                Route::post('/jenis-layanan-surat', [ResidentServiceTypeController::class, 'store']);
                Route::get('/jenis-layanan-surat/{type}/edit', [ResidentServiceTypeController::class, 'edit'])->whereNumber('type');
                Route::put('/jenis-layanan-surat/{type}', [ResidentServiceTypeController::class, 'update'])->whereNumber('type');
                Route::delete('/jenis-layanan-surat/{type}', [ResidentServiceTypeController::class, 'destroy'])->whereNumber('type');
                Route::get('/pengaturan-surat', [LetterFormatController::class, 'index']);
                Route::get('/pengaturan-surat/create', [LetterFormatController::class, 'create']);
                Route::post('/pengaturan-surat', [LetterFormatController::class, 'store']);
                Route::get('/pengaturan-surat/{format}/edit', [LetterFormatController::class, 'edit'])->whereNumber('format');
                Route::put('/pengaturan-surat/{format}', [LetterFormatController::class, 'update'])->whereNumber('format');
                Route::get('/kotak-pesan', [ResidentServiceMessageAdminController::class, 'index']);
                Route::get('/kotak-pesan/tulis', [ResidentServiceMessageAdminController::class, 'compose']);
                Route::post('/kotak-pesan', [ResidentServiceMessageAdminController::class, 'send']);
                Route::get('/kotak-pesan/{message}', [ResidentServiceMessageAdminController::class, 'show'])->whereNumber('message');
                Route::post('/kotak-pesan/{message}/balas', [ResidentServiceMessageAdminController::class, 'reply'])->whereNumber('message');
                Route::patch('/kotak-pesan/{message}/arsip', [ResidentServiceMessageAdminController::class, 'archive'])->whereNumber('message');
            });

            Route::get('/permohonan-surat', [ResidentServiceRequestAdminController::class, 'index']);
            Route::get('/permohonan-surat/{serviceRequest}', [ResidentServiceRequestAdminController::class, 'show'])->whereNumber('serviceRequest');
            Route::get('/permohonan-surat/{serviceRequest}/dokumen/{requestDocument}', [ResidentServiceRequestAdminController::class, 'downloadDocument'])
                ->whereNumber(['serviceRequest', 'requestDocument']);
            Route::patch('/permohonan-surat/{serviceRequest}', [ResidentServiceRequestAdminController::class, 'updateStatus'])
                ->whereNumber('serviceRequest');

            Route::get('/wilayah', [RegionController::class, 'index']);
            Route::get('/wilayah/create', [RegionController::class, 'create']);
            Route::post('/wilayah', [RegionController::class, 'store']);
            Route::get('/wilayah/{region}/edit', [RegionController::class, 'edit']);
            Route::put('/wilayah/{region}', [RegionController::class, 'update']);
            Route::delete('/wilayah/{region}', [RegionController::class, 'destroy']);

            Route::get('/keluarga', [FamilyController::class, 'index']);
            Route::get('/rumah-tangga', [FamilyController::class, 'index']);
            Route::get('/keluarga/create', [FamilyController::class, 'create']);
            Route::post('/keluarga', [FamilyController::class, 'store']);
            Route::post('/keluarga/{family}/anggota', [FamilyController::class, 'attachResident']);
            Route::delete('/keluarga/{family}/anggota/{resident}', [FamilyController::class, 'detachResident']);
            Route::get('/keluarga/{family}', [FamilyController::class, 'show']);
            Route::get('/keluarga/{family}/edit', [FamilyController::class, 'edit']);
            Route::put('/keluarga/{family}', [FamilyController::class, 'update']);
            Route::delete('/keluarga/{family}', [FamilyController::class, 'destroy']);

            Route::get('/surat', [IssuedLetterController::class, 'index']);
            Route::get('/surat/create', [IssuedLetterController::class, 'create']);
            Route::post('/surat', [IssuedLetterController::class, 'store']);
            Route::get('/surat/{letter}/edit', [IssuedLetterController::class, 'edit']);
            Route::put('/surat/{letter}', [IssuedLetterController::class, 'update']);
            Route::patch('/surat/{letter}/status', [IssuedLetterController::class, 'updateStatus']);
            Route::get('/surat/{letter}', [IssuedLetterController::class, 'show']);
        });
    });
};

$registerAdminRoutes('admin');

$registerAttendanceRoutes = function (): void {
    Route::prefix('kehadiran')->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index']);
        Route::get('/masuk', [AttendanceController::class, 'index']);
        Route::post('/masuk', [AttendanceController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/check-in', [AttendanceController::class, 'checkIn'])->middleware('throttle:10,1');
        Route::post('/check-out', [AttendanceController::class, 'checkOut'])->middleware('throttle:10,1');
        Route::post('/keluar', [AttendanceController::class, 'logout']);
    });
};
$registerAttendanceRoutes();

$registerResidentServiceRoutes = function (): void {
    Route::middleware(EnsureResidentServiceEnabled::class)
        ->prefix('layanan-mandiri')
        ->group(function (): void {
            Route::get('/', function (Request $request) {
                $accountId = $request->session()->get('resident_service_account_id');

                return redirect()->to(
                    rtrim((string) $request->attributes->get('village_home_path'), '/')
                    .'/layanan-mandiri'.($accountId ? '/beranda' : '/masuk')
                );
            });
            Route::get('/daftar', [ResidentServiceController::class, 'registrationForm']);
            Route::post('/daftar', [ResidentServiceController::class, 'register'])->middleware('throttle:5,1');
            Route::get('/masuk', [ResidentServiceController::class, 'loginForm']);
            Route::post('/masuk', [ResidentServiceController::class, 'login'])->middleware('throttle:10,1');
            Route::middleware(EnsureResidentServiceAccount::class)->group(function (): void {
                Route::get('/beranda', [ResidentServiceController::class, 'dashboard']);
                Route::get('/dokumen', [ResidentServiceController::class, 'documents']);
                Route::post('/dokumen', [ResidentServiceController::class, 'uploadDocument'])->middleware('throttle:10,1');
                Route::get('/dokumen/{document}/unduh', [ResidentServiceController::class, 'downloadDocument'])->whereNumber('document');
                Route::delete('/dokumen/{document}', [ResidentServiceController::class, 'deleteDocument'])->whereNumber('document');
                Route::get('/permohonan', [ResidentServiceController::class, 'serviceRequests']);
                Route::get('/permohonan/buat', [ResidentServiceController::class, 'createServiceRequest']);
                Route::post('/permohonan', [ResidentServiceController::class, 'storeServiceRequest'])->middleware('throttle:5,1');
                Route::get('/permohonan/{serviceRequest}', [ResidentServiceController::class, 'showServiceRequest'])->whereNumber('serviceRequest');
                Route::post('/permohonan/{serviceRequest}/lengkapi', [ResidentServiceController::class, 'completeServiceRequest'])->whereNumber('serviceRequest');
                Route::post('/permohonan/{serviceRequest}/batalkan', [ResidentServiceController::class, 'cancelServiceRequest'])->whereNumber('serviceRequest');
                Route::get('/pesan-masuk', [ResidentServiceController::class, 'inbox']);
                Route::get('/pesan-keluar', [ResidentServiceController::class, 'outbox']);
                Route::get('/pesan/tulis', [ResidentServiceController::class, 'composeMessage']);
                Route::post('/pesan', [ResidentServiceController::class, 'sendMessage'])->middleware('throttle:5,1');
                Route::get('/pesan/{message}', [ResidentServiceController::class, 'showMessage'])->whereNumber('message');
                Route::post('/ganti-pin', [ResidentServiceController::class, 'changePin']);
                Route::post('/keluar', [ResidentServiceController::class, 'logout']);
            });
        });
};
$registerResidentServiceRoutes();

Route::prefix('{village}')
    ->where(['village' => '[a-z0-9-]+'])
    ->group(function () use ($registerAdminRoutes, $registerResidentServiceRoutes, $registerAttendanceRoutes, $registerPublicInformationRoutes): void {
        $registerPublicInformationRoutes();
        Route::get('/pemerintahan', fn (Request $request) => redirect()->to(
            rtrim((string) $request->attributes->get('village_home_path'), '/').'/#aparatur-heading'
        ))->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
        Route::get('/media/webp/{image}', PublicWebpImageController::class)
            ->where('image', '[A-Za-z0-9_-]+');
        Route::get('/cari', [PublicSearchController::class, 'index'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
        Route::get('/lapak', [PublicLapakController::class, 'index'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, EnsureVillageModuleEnabled::class, TrackVillageVisit::class]);
        Route::get('/lapak/{record}', [PublicLapakController::class, 'show'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, EnsureVillageModuleEnabled::class, TrackVillageVisit::class])
            ->whereNumber('record');
        Route::get('/pembangunan', [PublicDevelopmentController::class, 'index'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
        Route::get('/artikel', [WebArticleController::class, 'publicIndex'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
        Route::get('/artikel/{slug}', [WebArticleController::class, 'publicShow'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
            ->where('slug', '[A-Za-z0-9-]+');
        Route::get('/galeri', [PublicWebGalleryController::class, 'index'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class]);
        Route::get('/galeri/{slug}', [PublicWebGalleryController::class, 'show'])
            ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
            ->where('slug', '[A-Za-z0-9-]+');
        $registerResidentServiceRoutes();
        $registerAdminRoutes('admin');
        $registerAttendanceRoutes();
    });

Route::get('/pwa/{village}/icon-{size}.png', function (Request $request, VillagePwaIcon $icon, string $villageSlug, string $size) {
    $imageSize = (int) $size;
    $village = $request->attributes->get('village');
    $png = $icon->generate($village['logo_path'] ?? null, $imageSize);

    if ($png !== null) {
        return response($png)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'private, no-store');
    }

    return response()->file(public_path("icons/icon-{$imageSize}x{$imageSize}.png"), [
        'Cache-Control' => 'private, no-store',
    ]);
})->where([
    'village' => '[a-z0-9-]+',
    'size' => '192|512',
])->name('village.icon');

Route::get('/pwa/{village}/manifest.webmanifest', function (Request $request) {
    $village = $request->attributes->get('village');
    $appName = $village['display_name'] ?? 'Desa '.$village['name'];
    $startUrl = $request->attributes->get('village_home_path');
    $icon192 = route('village.icon', ['village' => $village['slug'], 'size' => 192]);
    $icon512 = route('village.icon', ['village' => $village['slug'], 'size' => 512]);
    $icons = [[
        'src' => $icon192,
        'sizes' => '192x192',
        'type' => 'image/png',
        'purpose' => 'any',
    ], [
        'src' => $icon512,
        'sizes' => '512x512',
        'type' => 'image/png',
        'purpose' => 'any maskable',
    ]];

    return response()->json([
        'id' => $startUrl,
        'name' => $appName,
        'short_name' => $appName,
        'description' => 'Layanan dan informasi '.$village['name'].' dengan NextSID.',
        'lang' => 'id',
        'start_url' => $startUrl,
        'scope' => $startUrl,
        'display' => 'standalone',
        'display_override' => ['window-controls-overlay', 'standalone', 'minimal-ui'],
        'orientation' => 'portrait-primary',
        'categories' => ['government', 'productivity', 'news'],
        'shortcuts' => [
            [
                'name' => 'Artikel desa',
                'short_name' => 'Artikel',
                'url' => rtrim($startUrl, '/').'/artikel',
                'icons' => $icons,
            ],
            [
                'name' => 'Galeri desa',
                'short_name' => 'Galeri',
                'url' => rtrim($startUrl, '/').'/galeri',
                'icons' => $icons,
            ],
        ],
        'background_color' => '#f4f6fa',
        'theme_color' => '#206bc4',
        'icons' => $icons,
    ])->header('Content-Type', 'application/manifest+json')
        ->header('Cache-Control', 'private, no-store');
})->where('village', '[a-z0-9-]+')->name('village.manifest');

Route::get('/{village}', $renderVillagePortal)
    ->middleware([EnsureVillagePublicSiteEnabled::class, TrackVillageVisit::class])
    ->where('village', '(?!install$)[a-z0-9-]+')
    ->name('village.home');
