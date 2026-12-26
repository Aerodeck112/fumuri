<?php
declare(strict_types=1);

use Fumuri\Controllers as C;
use Fumuri\Controllers\Admin as A;
use Fumuri\Core\Router;

return static function (Router $r): void {
    // ------------------------------------------------------------ Site public
    $r->get('/', [C\HomeController::class, 'home']);
    $r->get('/meniu', [C\MenuController::class, 'index']);
    $r->get('/produs/{slug}', [C\MenuController::class, 'product']);
    $r->get('/contact', [C\HomeController::class, 'contact']);
    $r->post('/contact', [C\HomeController::class, 'contactSend'], ['api']);

    $r->get('/cos', [C\CartController::class, 'page']);
    $r->get('/api/cart', [C\CartController::class, 'state'], ['api']);
    $r->post('/api/cart/add', [C\CartController::class, 'add'], ['api']);
    $r->post('/api/cart/update', [C\CartController::class, 'update'], ['api']);
    $r->post('/api/cart/remove', [C\CartController::class, 'remove'], ['api']);
    $r->post('/api/cart/coupon', [C\CartController::class, 'coupon'], ['api']);

    $r->get('/comanda', [C\CheckoutController::class, 'show']);
    $r->post('/api/checkout/quote', [C\CheckoutController::class, 'quote'], ['api']);
    $r->post('/comanda', [C\CheckoutController::class, 'place']);
    $r->get('/comanda/{token:[a-f0-9]{40}}', [C\CheckoutController::class, 'order']);
    $r->post('/comanda/{token:[a-f0-9]{40}}/plateste', [C\CheckoutController::class, 'pay']);
    $r->post('/api/order/{token:[a-f0-9]{40}}/tracked', [C\CheckoutController::class, 'tracked'], ['api']);
    $r->get('/plata/succes', [C\CheckoutController::class, 'paySuccess']);
    $r->get('/plata/anulata', [C\CheckoutController::class, 'payCancelled']);
    $r->post('/webhooks/stripe', [C\WebhookController::class, 'stripe'], ['nocsrf']);

    $r->get('/rezervari', [C\ReservationController::class, 'show']);
    $r->post('/rezervari', [C\ReservationController::class, 'store'], ['api']);
    $r->get('/rezervari/{token:[a-f0-9]{40}}', [C\ReservationController::class, 'view']);
    $r->post('/rezervari/{token:[a-f0-9]{40}}/anuleaza', [C\ReservationController::class, 'cancel'], ['api']);

    // Card cadou cumparat online
    $r->get('/card-cadou', [C\GiftCardController::class, 'show']);
    $r->post('/card-cadou', [C\GiftCardController::class, 'buy'], ['api']);
    $r->get('/card-cadou/{token:[a-f0-9]{40}}', [C\GiftCardController::class, 'view']);

    // FUMURI Club
    $r->get('/club', [C\ClubController::class, 'show']);
    $r->post('/club/inscriere', [C\ClubController::class, 'join'], ['api']);
    $r->post('/club/intra', [C\ClubController::class, 'login'], ['api']);
    $r->get('/club/intra/{token:[A-Za-z0-9]{20,80}}', [C\ClubController::class, 'enter']);
    $r->post('/club/intra/confirma', [C\ClubController::class, 'enterPost'], ['api']);
    $r->get('/club/cont', [C\ClubController::class, 'account']);
    $r->post('/club/cont/recompensa', [C\ClubController::class, 'redeem']);
    $r->post('/club/cont/card-cadou', [C\ClubController::class, 'giftCard']);
    $r->post('/club/iesire', [C\ClubController::class, 'logout']);

    $r->get('/dezabonare/{id:\d+}-{sig:[a-f0-9]{32}}', [C\PageController::class, 'unsubscribe']);
    $r->post('/dezabonare/{id:\d+}-{sig:[a-f0-9]{32}}', [C\PageController::class, 'unsubscribeConfirm'], ['api']);

    $r->get('/meat-atlas', [C\BrandController::class, 'atlas']);
    $r->get('/smoke-lab', [C\BrandController::class, 'smokeLab']);
    $r->get('/restaurant', [C\BrandController::class, 'restaurant']);
    $r->get('/on-wheels', [C\BrandController::class, 'wheels']);
    $r->get('/catering', [C\CateringController::class, 'show']);
    $r->post('/catering', [C\CateringController::class, 'store'], ['api']);
    $r->get('/catering/{token:[a-f0-9]{40}}', [C\CateringController::class, 'view']);
    $r->post('/catering/{token:[a-f0-9]{40}}/raspuns', [C\CateringController::class, 'answer'], ['api']);

    $r->get('/sitemap.xml', [C\SystemController::class, 'sitemap']);
    $r->get('/robots.txt', [C\SystemController::class, 'robots']);
    $r->get('/llms.txt', [C\SystemController::class, 'llms']);
    $r->get('/llms-full.txt', [C\SystemController::class, 'llmsFull']);
    $r->get('/{indexnow:indexnow-[a-f0-9]{32}\.txt}', [C\SystemController::class, 'indexNowKey']);
    $r->get('/{gsc:google[a-z0-9]{8,40}\.html}', [C\SystemController::class, 'gscFile']);
    $r->get('/feed/google-merchant.xml', [C\SystemController::class, 'merchantFeed']);
    $r->get('/site.webmanifest', [C\SystemController::class, 'manifest']);
    $r->get('/cron/{key}', [C\SystemController::class, 'cron']);

    // ------------------------------------------------- FUMURI Control Center
    $r->get('/control/login', [A\AuthController::class, 'loginForm']);
    $r->post('/control/login', [A\AuthController::class, 'login']);
    $r->get('/control/login/2fa', [A\AuthController::class, 'twoFactorForm']);
    $r->post('/control/login/2fa', [A\AuthController::class, 'twoFactor']);

    $r->group('/control', ['admin'], static function (Router $r): void {
        $r->post('/logout', [A\AuthController::class, 'logout']);
        $r->get('', [A\DashboardController::class, 'index']);
        $r->get('/profil', [A\ProfileController::class, 'show']);
        $r->post('/profil/parola', [A\ProfileController::class, 'password']);
        $r->post('/profil/2fa/start', [A\ProfileController::class, 'twoFactorStart']);
        $r->post('/profil/2fa/confirma', [A\ProfileController::class, 'twoFactorConfirm']);
        $r->post('/profil/2fa/dezactiveaza', [A\ProfileController::class, 'twoFactorDisable']);

        // Comenzi
        $r->group('', ['perm:orders'], static function (Router $r): void {
            $r->get('/comenzi', [A\OrdersController::class, 'index']);
            $r->get('/comenzi/export', [A\OrdersController::class, 'export']);
            $r->get('/comenzi/productie', [A\OrdersController::class, 'production']);
            $r->get('/comenzi/centralizator', [A\OrdersController::class, 'daily']);
            $r->get('/comenzi/{id:\d+}', [A\OrdersController::class, 'show']);
            $r->post('/comenzi/{id:\d+}/status', [A\OrdersController::class, 'status']);
            $r->post('/comenzi/{id:\d+}/plata', [A\OrdersController::class, 'payment']);
            $r->post('/comenzi/{id:\d+}/rambursare', [A\OrdersController::class, 'refund']);
            $r->post('/comenzi/{id:\d+}/nota', [A\OrdersController::class, 'note']);
            $r->post('/comenzi/{id:\d+}/retrimite', [A\OrdersController::class, 'resend']);
        });
        // Catering
        $r->group('', ['perm:catering'], static function (Router $r): void {
            $r->get('/catering', [A\CateringController::class, 'index']);
            $r->post('/catering/setari', [A\CateringController::class, 'settings']);
            $r->get('/catering/{id:\d+}', [A\CateringController::class, 'show']);
            $r->post('/catering/{id:\d+}/oferta', [A\CateringController::class, 'offer']);
            $r->post('/catering/{id:\d+}/status', [A\CateringController::class, 'status']);
        });
        // FUMURI Club
        $r->group('', ['perm:club'], static function (Router $r): void {
            $r->get('/club', [A\ClubController::class, 'index']);
            $r->get('/club/export', [A\ClubController::class, 'export']);
            $r->get('/club/membru/{id:\d+}', [A\ClubController::class, 'member']);
            $r->post('/club/membru/{id:\d+}/ajustare', [A\ClubController::class, 'adjust']);
            $r->get('/club/setari', [A\ClubController::class, 'settings']);
            $r->post('/club/setari', [A\ClubController::class, 'saveSettings']);
            $r->post('/club/recompensa', [A\ClubController::class, 'saveReward']);
            $r->post('/club/recompensa/{id:\d+}/sterge', [A\ClubController::class, 'deleteReward']);
            $r->get('/club/carduri', [A\ClubController::class, 'cards']);
            $r->post('/club/carduri', [A\ClubController::class, 'issueCards']);
            $r->post('/club/carduri/online', [A\ClubController::class, 'saveOnline']);
            $r->get('/club/carduri/export', [A\ClubController::class, 'exportCards']);
            $r->post('/club/carduri/{id:\d+}/anuleaza', [A\ClubController::class, 'voidCard']);
        });
        // Rezervari de mese si evenimente
        $r->get('/rezervari', [A\ReservationsController::class, 'index'], ['perm:reservations']);
        $r->post('/rezervari/setari', [A\ReservationsController::class, 'settings'], ['perm:reservations']);
        $r->post('/rezervari/{id:\d+}/status', [A\ReservationsController::class, 'status'], ['perm:reservations']);
        // Interfata simplificata pentru personal
        $r->get('/azi', [A\StaffController::class, 'index'], ['perm:staff']);
        $r->post('/azi/{id:\d+}/status', [A\StaffController::class, 'status'], ['perm:staff']);

        // Catalog
        $r->group('', ['perm:catalog'], static function (Router $r): void {
            $r->get('/produse', [A\ProductsController::class, 'index']);
            $r->get('/produse/nou', [A\ProductsController::class, 'form']);
            $r->get('/produse/{id:\d+}', [A\ProductsController::class, 'form']);
            $r->post('/produse/salveaza', [A\ProductsController::class, 'save']);
            $r->post('/produse/{id:\d+}/sterge', [A\ProductsController::class, 'delete']);
            $r->post('/produse/{id:\d+}/comuta', [A\ProductsController::class, 'toggle']);
            $r->get('/categorii', [A\CategoriesController::class, 'index']);
            $r->post('/categorii/salveaza', [A\CategoriesController::class, 'save']);
            $r->post('/categorii/{id:\d+}/sterge', [A\CategoriesController::class, 'delete']);
            $r->get('/optiuni', [A\OptionsController::class, 'index']);
            $r->post('/optiuni/grup', [A\OptionsController::class, 'saveGroup']);
            $r->post('/optiuni/grup/{id:\d+}/sterge', [A\OptionsController::class, 'deleteGroup']);
            $r->post('/optiuni/optiune', [A\OptionsController::class, 'saveOption']);
            $r->post('/optiuni/optiune/{id:\d+}/sterge', [A\OptionsController::class, 'deleteOption']);
            $r->get('/fotografii', [A\MediaController::class, 'index']);
            $r->post('/fotografii/incarca', [A\MediaController::class, 'upload']);
            $r->post('/fotografii/alt', [A\MediaController::class, 'alt']);
            $r->post('/fotografii/sterge', [A\MediaController::class, 'delete']);
        });

        // Campanii, promotii, cupoane
        $r->group('', ['perm:promotions'], static function (Router $r): void {
            $r->get('/campanii', [A\CampaignsController::class, 'index']);
            $r->get('/campanii/nou', [A\CampaignsController::class, 'form']);
            $r->get('/campanii/{id:\d+}', [A\CampaignsController::class, 'form']);
            $r->post('/campanii/salveaza', [A\CampaignsController::class, 'save']);
            $r->post('/campanii/{id:\d+}/comuta', [A\CampaignsController::class, 'toggle']);
            $r->post('/campanii/{id:\d+}/produse', [A\CampaignsController::class, 'products']);
            $r->post('/campanii/{id:\d+}/sterge', [A\CampaignsController::class, 'delete']);
            $r->get('/promotii', [A\PromotionsController::class, 'index']);
            $r->post('/promotii/salveaza', [A\PromotionsController::class, 'savePromotion']);
            $r->post('/promotii/{id:\d+}/sterge', [A\PromotionsController::class, 'deletePromotion']);
            $r->post('/promotii/reguli', [A\PromotionsController::class, 'rules']);
            $r->post('/cupoane/salveaza', [A\PromotionsController::class, 'saveCoupon']);
            $r->post('/cupoane/{id:\d+}/sterge', [A\PromotionsController::class, 'deleteCoupon']);
        });

        // Program, intervale, capacitate
        $r->group('', ['perm:schedule'], static function (Router $r): void {
            $r->get('/program', [A\ScheduleController::class, 'index']);
            $r->post('/program/orar', [A\ScheduleController::class, 'hours']);
            $r->post('/program/sablon', [A\ScheduleController::class, 'template']);
            $r->post('/program/sablon/{id:\d+}/sterge', [A\ScheduleController::class, 'deleteTemplate']);
            $r->get('/capacitate', [A\ScheduleController::class, 'capacity']);
            $r->post('/capacitate/zi', [A\ScheduleController::class, 'day']);
            $r->post('/capacitate/interval', [A\ScheduleController::class, 'slot']);
            $r->post('/capacitate/interval/{id:\d+}/sterge', [A\ScheduleController::class, 'deleteSlot']);
        });

        $r->get('/rapoarte', [A\ReportsController::class, 'index'], ['perm:reports']);
        $r->get('/rapoarte/export', [A\ReportsController::class, 'export'], ['perm:reports']);
        $r->get('/clienti', [A\CustomersController::class, 'index'], ['perm:customers']);
        $r->get('/clienti/{id:\d+}', [A\CustomersController::class, 'show'], ['perm:customers']);
        $r->post('/clienti/{id:\d+}/nota', [A\CustomersController::class, 'note'], ['perm:customers']);
        $r->post('/clienti/{id:\d+}/marketing', [A\CustomersController::class, 'marketing'], ['perm:customers']);
        $r->get('/clienti/export', [A\CustomersController::class, 'export'], ['perm:customers']);
        $r->post('/clienti/{id:\d+}/sterge', [A\CustomersController::class, 'anonymize'], ['perm:customers']);

        $r->get('/plati', [A\PaymentsController::class, 'index'], ['perm:payments']);
        $r->post('/plati/setari', [A\PaymentsController::class, 'save'], ['perm:payments']);
        $r->post('/plati/test', [A\PaymentsController::class, 'test'], ['perm:payments']);

        // Continut
        $r->group('', ['perm:content'], static function (Router $r): void {
            $r->get('/pagini', [A\PagesController::class, 'index']);
            $r->get('/pagini/nou', [A\PagesController::class, 'form']);
            $r->get('/pagini/{id:\d+}', [A\PagesController::class, 'form']);
            $r->post('/pagini/salveaza', [A\PagesController::class, 'save']);
            $r->post('/pagini/{id:\d+}/sterge', [A\PagesController::class, 'delete']);
            $r->post('/continut/brand', [A\ContentController::class, 'brand']);
            $r->get('/continut', [A\ContentController::class, 'index']);
            $r->post('/continut', [A\ContentController::class, 'save']);
            $r->get('/traduceri', [A\TranslationsController::class, 'index']);
            $r->post('/traduceri', [A\TranslationsController::class, 'save']);
            $r->post('/traduceri/limbi', [A\TranslationsController::class, 'locales']);
            $r->post('/traduceri/implicite', [A\TranslationsController::class, 'defaults']);
        });

        $r->get('/emailuri', [A\EmailsController::class, 'index'], ['perm:emails']);
        $r->post('/emailuri/setari', [A\EmailsController::class, 'settings'], ['perm:emails']);
        $r->post('/emailuri/sablon', [A\EmailsController::class, 'template'], ['perm:emails']);
        $r->post('/emailuri/test', [A\EmailsController::class, 'test'], ['perm:emails']);
        $r->post('/emailuri/automate', [A\EmailsController::class, 'automation'], ['perm:emails']);

        $r->get('/seo', [A\SeoController::class, 'index'], ['perm:seo']);
        $r->post('/seo', [A\SeoController::class, 'save'], ['perm:seo']);
        $r->post('/seo/indexnow', [A\SeoController::class, 'indexNow'], ['perm:seo']);
        $r->get('/marketing', [A\MarketingController::class, 'index'], ['perm:marketing']);
        $r->post('/marketing', [A\MarketingController::class, 'save'], ['perm:marketing']);
        $r->post('/marketing/search-console', [A\MarketingController::class, 'gsc'], ['perm:marketing']);
        $r->group('', ['perm:marketing'], static function (Router $r): void {
            $r->get('/newsletter', [A\NewsletterController::class, 'index']);
            $r->get('/newsletter/nou', [A\NewsletterController::class, 'form']);
            $r->get('/newsletter/{id:\d+}', [A\NewsletterController::class, 'form']);
            $r->post('/newsletter/salveaza', [A\NewsletterController::class, 'save']);
            $r->post('/newsletter/{id:\d+}/test', [A\NewsletterController::class, 'test']);
            $r->post('/newsletter/{id:\d+}/trimite', [A\NewsletterController::class, 'send']);
            $r->post('/newsletter/{id:\d+}/opreste', [A\NewsletterController::class, 'stop']);
            $r->post('/newsletter/{id:\d+}/copiaza', [A\NewsletterController::class, 'duplicate']);
            $r->post('/newsletter/{id:\d+}/sterge', [A\NewsletterController::class, 'delete']);
        });

        $r->get('/setari', [A\SettingsController::class, 'index'], ['perm:settings']);
        $r->post('/setari', [A\SettingsController::class, 'save'], ['perm:settings']);
        $r->post('/setari/sal', [A\SettingsController::class, 'sal'], ['perm:settings']);

        $r->get('/utilizatori', [A\UsersController::class, 'index'], ['perm:users']);
        $r->post('/utilizatori/salveaza', [A\UsersController::class, 'save'], ['perm:users']);
        $r->post('/utilizatori/{id:\d+}/sterge', [A\UsersController::class, 'delete'], ['perm:users']);
        $r->post('/utilizatori/{id:\d+}/reset-2fa', [A\UsersController::class, 'reset2fa'], ['perm:users']);

        $r->get('/securitate', [A\SecurityController::class, 'index'], ['perm:security']);
        $r->post('/securitate', [A\SecurityController::class, 'save'], ['perm:security']);

        // Mentenanta
        $r->group('', ['perm:maintenance'], static function (Router $r): void {
            $r->get('/mentenanta', [A\MaintenanceController::class, 'index']);
            $r->post('/mentenanta/mod', [A\MaintenanceController::class, 'mode']);
            $r->post('/mentenanta/sarcina', [A\MaintenanceController::class, 'task']);
            $r->get('/mentenanta/jurnal', [A\MaintenanceController::class, 'log']);
            $r->get('/mentenanta/jurnal/descarca', [A\MaintenanceController::class, 'downloadLog']);
        });

        $r->get('/backup', [A\BackupController::class, 'index'], ['perm:backup']);
        $r->post('/backup/creeaza', [A\BackupController::class, 'create'], ['perm:backup']);
        $r->get('/backup/{id:\d+}/descarca', [A\BackupController::class, 'download'], ['perm:backup']);
        $r->post('/backup/{id:\d+}/restaureaza', [A\BackupController::class, 'restore'], ['perm:backup']);
        $r->post('/backup/{id:\d+}/sterge', [A\BackupController::class, 'delete'], ['perm:backup']);

        $r->get('/actualizari', [A\UpdatesController::class, 'index'], ['perm:updates']);
        $r->post('/actualizari/incarca', [A\UpdatesController::class, 'upload'], ['perm:updates']);
        $r->post('/actualizari/aplica', [A\UpdatesController::class, 'apply'], ['perm:updates']);
        $r->post('/actualizari/anuleaza', [A\UpdatesController::class, 'discard'], ['perm:updates']);
        $r->post('/actualizari/mentenanta', [A\UpdatesController::class, 'maintenance'], ['perm:updates']);
        $r->post('/actualizari/migratii', [A\UpdatesController::class, 'migrate'], ['perm:updates']);
    });
};
