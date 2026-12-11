<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionImportController;
use App\Http\Controllers\ContentModerationController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DiscoveryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ListingClaimController;
use App\Http\Controllers\ListingContactController;
use App\Http\Controllers\MonetizationAdminController;
use App\Http\Controllers\OwnerListingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfessionalProfileController;
use App\Http\Controllers\ReferenceAdminController;
use App\Http\Controllers\ReportModerationController;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('discovery.robots');
Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('discovery.sitemap');
Route::get('/sitemap/{kind}/{page}.xml', [DiscoveryController::class, 'sitemap'])
    ->whereIn('kind', ['pages', 'categories', 'annonces', 'professionnels'])->where('page', '[1-9][0-9]{0,7}')->name('discovery.sitemap.page');

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/professionnels', [ProfessionalProfileController::class, 'index'])->name('professionals.index');
Route::get('/professionnels/{profile:reference}/logo', [ProfessionalProfileController::class, 'logo'])->whereUlid('profile')->name('professionals.logo');
Route::get('/professionnels/{profile:reference}', [ProfessionalProfileController::class, 'show'])->whereUlid('profile')->name('professionals.show');
Route::post('/publicites/{campaign:reference}/visiter', [MonetizationAdminController::class, 'click'])->whereUlid('campaign')->middleware('throttle:30,1')->name('advertising.click');
Route::get('/annonces', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/categories/{category:slug}', [CatalogController::class, 'category'])->name('catalog.category');
Route::get('/annonces/{reference}', [CatalogController::class, 'show'])->whereUlid('reference')->name('catalog.show');
Route::get('/annonces/{listing:reference}/photos/{image}/{size}', [CatalogController::class, 'photo'])
    ->whereUlid('image')->whereIn('size', ['thumb', 'display'])->name('catalog.photo');

Route::middleware('guest')->group(function () {
    Route::view('/connexion', 'account.form', ['mode' => 'login'])->name('login');
    Route::post('/connexion', [AccountController::class, 'login'])->middleware('throttle:6,1');
    Route::view('/inscription', 'account.form', ['mode' => 'register'])->name('register');
    Route::post('/inscription', [AccountController::class, 'register'])->middleware('throttle:5,1');
    Route::view('/mot-de-passe-oublie', 'account.form', ['mode' => 'forgot'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [AccountController::class, 'sendResetLink'])->middleware('throttle:4,1')->name('password.email');
    Route::get('/mot-de-passe/{token}', fn (string $token) => view('account.form', ['mode' => 'reset', 'token' => $token]))->name('password.reset');
    Route::post('/mot-de-passe', [AccountController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/deconnexion', [AccountController::class, 'logout'])->name('logout');
    Route::view('/verification', 'account.verify')->name('verification.notice');
    Route::get('/verification/{id}/{hash}', [AccountController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/verification', [AccountController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::get('/mon-compte', [AccountController::class, 'dashboard'])->middleware(['verified', 'client.account'])->name('dashboard');
    Route::view('/administration', 'account.backoffice')->middleware(['verified', 'can:access-backoffice'])->name('backoffice');
});

Route::middleware(['auth', 'auth.session', 'verified', 'client.account'])->group(function () {
    Route::get('/mon-compte/offres', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/mon-compte/paiements', [PaymentController::class, 'checkout'])->middleware('throttle:15,1')->name('payments.checkout');
    Route::get('/mon-compte/paiements/{payment:reference}', [PaymentController::class, 'show'])->whereUlid('payment')->name('payments.show');
    Route::post('/mon-compte/paiements/{payment:reference}/simuler', [PaymentController::class, 'simulate'])->whereUlid('payment')->middleware('throttle:15,1')->name('payments.simulate');
    Route::get('/mon-compte/vitrine', [ProfessionalProfileController::class, 'edit'])->name('professionals.edit');
    Route::post('/mon-compte/vitrine/logo', [ProfessionalProfileController::class, 'saveLogo'])->middleware('throttle:8,1')->name('professionals.logo.save');
    Route::put('/mon-compte/vitrine', [ProfessionalProfileController::class, 'save'])->middleware('throttle:12,1')->name('professionals.save');
});

Route::middleware(['auth', 'auth.session', 'verified', 'can:review-collection'])->group(function () {
    Route::get('/administration/gestion', [AdministrationController::class, 'index'])->name('administration.overview');
    Route::post('/administration/comptes/{user}/roles', [AdministrationController::class, 'roles'])->whereNumber('user')->middleware('throttle:20,1')->name('administration.roles');
    Route::get('/administration/monetisation', [MonetizationAdminController::class, 'index'])->name('monetization.index');
    Route::post('/administration/monetisation/offres/{plan?}', [MonetizationAdminController::class, 'plan'])->whereNumber('plan')->name('monetization.plan');
    Route::post('/administration/monetisation/campagnes/{campaign?}', [MonetizationAdminController::class, 'campaign'])->whereNumber('campaign')->name('monetization.campaign');
    Route::get('/administration/monetisation/paiements/{payment:reference}', [MonetizationAdminController::class, 'payment'])->whereUlid('payment')->name('monetization.payment');
    Route::post('/administration/monetisation/paiements/{payment:reference}/rembourser', [MonetizationAdminController::class, 'refund'])->whereUlid('payment')->middleware('throttle:15,1')->name('monetization.refund');
    Route::get('/administration/referentiels/{kind}/{id?}', [ReferenceAdminController::class, 'index'])->whereIn('kind', ['categories', 'locations', 'attributes'])->whereNumber('id')->name('references.index');
    Route::post('/administration/referentiels/{kind}/{id?}', [ReferenceAdminController::class, 'save'])->whereIn('kind', ['categories', 'locations', 'attributes'])->whereNumber('id')->middleware('throttle:30,1')->name('references.save');
});

Route::middleware(['auth', 'auth.session', 'verified', 'can:moderate-reports'])->group(function () {
    Route::get('/administration/professionnels', [ProfessionalProfileController::class, 'review'])->name('professionals.review');
    Route::post('/administration/professionnels/{profile:reference}', [ProfessionalProfileController::class, 'verify'])
        ->whereUlid('profile')->middleware('throttle:30,1')->name('professionals.verify');
    Route::get('/administration/annonces/{listing:reference}', [AdministrationController::class, 'listing'])->whereUlid('listing')->name('administration.listing');
    Route::get('/administration/annonces/{listing:reference}/photos/{image}', [AdministrationController::class, 'image'])->whereUlid(['listing', 'image'])->name('administration.image');
    Route::get('/administration/contenus', [ContentModerationController::class, 'index'])->name('content-moderation.index');
    Route::post('/administration/contenus/{report}', [ContentModerationController::class, 'decide'])->whereNumber('report')->name('content-moderation.decide');
    Route::post('/administration/recours/{appeal}', [ContentModerationController::class, 'decideAppeal'])->whereNumber('appeal')->name('content-moderation.appeal');
    Route::get('/administration/signalements', [ReportModerationController::class, 'index'])->name('moderation.reports');
    Route::post('/administration/signalements/{report}', [ReportModerationController::class, 'decide'])
        ->whereNumber('report')->middleware('throttle:30,1')->name('moderation.reports.decide');
});

Route::middleware(['auth', 'auth.session', 'client.account'])->group(function () {
    Route::get('/mon-compte/recours', [ContentModerationController::class, 'appeals'])->name('appeals.index');
    Route::post('/mon-compte/recours/{report}', [ContentModerationController::class, 'appeal'])->whereNumber('report')->middleware('throttle:8,1')->name('appeals.store');
});

Route::middleware(['auth', 'auth.session', 'verified', 'can:access-collection'])
    ->prefix('administration/collecte')->name('collection.')->group(function () {
        Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('discovery.robots');
        Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('discovery.sitemap');
        Route::get('/sitemap/{kind}/{page}.xml', [DiscoveryController::class, 'sitemap'])
            ->whereIn('kind', ['pages', 'categories', 'annonces', 'professionnels'])->where('page', '[1-9][0-9]{0,7}')->name('discovery.sitemap.page');

        Route::get('/', [CollectionController::class, 'index'])->name('index');
        Route::middleware('can:submit-collection')->group(function () {
            Route::get('/nouvelle', [CollectionController::class, 'create'])->name('create');
            Route::get('/import', [CollectionImportController::class, 'create'])->name('import.create');
            Route::post('/import/apercu', [CollectionImportController::class, 'preview'])->middleware('throttle:6,1')->name('import.preview');
            Route::post('/import', [CollectionImportController::class, 'store'])->middleware('throttle:6,1')->name('import.store');
            Route::post('/', [CollectionController::class, 'store'])->middleware('throttle:12,1')->name('store');
        });
        Route::middleware('can:review-collection')->group(function () {
            Route::get('/{record}', [CollectionController::class, 'show'])->name('show');
            Route::get('/{record}/photos/{image}', [CollectionController::class, 'photo'])->whereUlid('image')->name('photo');
            Route::get('/{record}/autorisation', [CollectionController::class, 'proof'])->middleware('signed')->name('proof');
            Route::post('/{record}/publier', [CollectionController::class, 'publish'])->name('publish');
            Route::post('/{record}/cloturer', [CollectionController::class, 'close'])->middleware('throttle:15,1')->name('close');
            Route::post('/{record}/disponibilite', [CollectionController::class, 'confirmAvailability'])->name('availability');
            Route::post('/{record}/revendications/{claim}', [ListingClaimController::class, 'decide'])->scopeBindings()->name('claim.decide');
            Route::post('/{record}/retirer', [CollectionController::class, 'withdraw'])->name('withdraw');
        });
    });

Route::middleware(['auth', 'auth.session', 'verified', 'client.account'])->prefix('mon-compte/annonces')->name('owner.listings.')->group(function () {
    Route::get('/robots.txt', [DiscoveryController::class, 'robots'])->name('discovery.robots');
    Route::get('/sitemap.xml', [DiscoveryController::class, 'sitemap'])->name('discovery.sitemap');
    Route::get('/sitemap/{kind}/{page}.xml', [DiscoveryController::class, 'sitemap'])
        ->whereIn('kind', ['pages', 'categories', 'annonces', 'professionnels'])->where('page', '[1-9][0-9]{0,7}')->name('discovery.sitemap.page');

    Route::get('/', [OwnerListingController::class, 'index'])->name('index');
    Route::get('/nouvelle', [OwnerListingController::class, 'create'])->name('create');
    Route::post('/', [OwnerListingController::class, 'store'])->middleware('throttle:12,1')->name('store');
    Route::get('/{listing:reference}', [OwnerListingController::class, 'edit'])->name('edit');
    Route::patch('/{listing:reference}', [OwnerListingController::class, 'update'])->middleware('throttle:12,1')->name('update');
    Route::post('/{listing:reference}/archiver', [OwnerListingController::class, 'archive'])->name('archive');
});

Route::post('/annonces/{listing:reference}/whatsapp', [ListingContactController::class, 'redirect'])
    ->middleware('throttle:15,1')->name('catalog.whatsapp');

Route::middleware(['auth', 'auth.session', 'verified', 'client.account'])->group(function () {
    Route::post('/annonces/{listing:reference}/signaler', [ContentModerationController::class, 'report'])->middleware('throttle:8,1')->name('content.report');
    Route::post('/annonces/{listing:reference}/revendiquer', [ListingClaimController::class, 'store'])->middleware('throttle:6,1')->name('collection.claim');
    Route::get('/mon-compte/favoris', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::put('/annonces/{listing:reference}/favori', [FavoriteController::class, 'store'])->middleware('throttle:30,1')->name('favorites.store');
    Route::delete('/annonces/{listing:reference}/favori', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    Route::get('/mon-compte/annonces/{listing:reference}/contact', [ListingContactController::class, 'show'])->name('owner.contact.show');
    Route::post('/mon-compte/annonces/{listing:reference}/contact', [ListingContactController::class, 'store'])->name('owner.contact.store');
    Route::delete('/mon-compte/annonces/{listing:reference}/contact', [ListingContactController::class, 'destroy'])->name('owner.contact.destroy');

    Route::get('/messagerie', [ConversationController::class, 'index'])->name('messages.index');
    Route::post('/annonces/{listing:reference}/conversation', [ConversationController::class, 'start'])
        ->middleware('throttle:12,1')->name('messages.start');
    Route::get('/messagerie/{conversation:reference}', [ConversationController::class, 'show'])->name('messages.show');
    Route::post('/messagerie/{conversation:reference}', [ConversationController::class, 'send'])
        ->middleware('throttle:30,1')->name('messages.send');
    Route::post('/messagerie/{conversation:reference}/blocage', [ConversationController::class, 'block'])->name('messages.block');
    Route::delete('/messagerie/{conversation:reference}/blocage', [ConversationController::class, 'unblock'])->name('messages.unblock');
    Route::post('/messagerie/{conversation:reference}/signalement/{message}', [ConversationController::class, 'report'])
        ->whereUlid('message')->middleware('throttle:12,1')->name('messages.report');
});
