<?php
/**
 * Every URL the app answers: "METHOD /path" => [controller, method, who].
 * who: any = everyone, guest = signed out only, customer, owner.
 */
declare(strict_types=1);

use App\Controllers\AuthController as Auth;
use App\Controllers\BatchController as Batch;
use App\Controllers\CatalogController as Catalog;
use App\Controllers\CustomerController as Customer;
use App\Controllers\MemberController as Member;
use App\Controllers\OwnerController as Owner;
use App\Controllers\PublicController as Pages;
use App\Controllers\ReviewController as Review;

return [
    'GET /' => [Pages::class, 'home', 'any'],

    'GET /login' => [Auth::class, 'showLogin', 'guest'],
    'POST /login' => [Auth::class, 'login', 'guest'],
    'GET /register' => [Auth::class, 'showRegister', 'guest'],
    'POST /register' => [Auth::class, 'register', 'guest'],
    'POST /logout' => [Auth::class, 'logout', 'any'],

    'GET /dashboard' => [Customer::class, 'dashboard', 'customer'],
    'GET /claim' => [Customer::class, 'dashboard', 'customer'],
    'POST /claim' => [Customer::class, 'claim', 'customer'],
    'GET /rewards' => [Customer::class, 'rewards', 'customer'],
    'POST /rewards/redeem' => [Customer::class, 'redeem', 'customer'],
    'GET /history' => [Customer::class, 'history', 'customer'],

    'GET /owner' => [Owner::class, 'dashboard', 'owner'],
    'GET /owner/security' => [Owner::class, 'security', 'owner'],
    'GET /owner/activity' => [Owner::class, 'activityLog', 'owner'],

    'GET /owner/products' => [Catalog::class, 'products', 'owner'],
    'POST /owner/products' => [Catalog::class, 'saveProduct', 'owner'],
    'GET /owner/rewards' => [Catalog::class, 'rewards', 'owner'],
    'POST /owner/rewards' => [Catalog::class, 'saveReward', 'owner'],

    'GET /owner/batches' => [Batch::class, 'index', 'owner'],
    'POST /owner/batches' => [Batch::class, 'create', 'owner'],
    'GET /owner/batches/view' => [Batch::class, 'show', 'owner'],
    'POST /owner/batches/activate' => [Batch::class, 'activate', 'owner'],
    'POST /owner/batches/void' => [Batch::class, 'void', 'owner'],
    'GET /owner/batches/csv' => [Batch::class, 'csv', 'owner'],
    'GET /owner/batches/labels' => [Batch::class, 'labels', 'owner'],
    'POST /owner/batches/discard' => [Batch::class, 'discard', 'owner'],
    'POST /owner/codes/lookup' => [Batch::class, 'lookup', 'owner'],
    'POST /owner/codes/void' => [Batch::class, 'voidCode', 'owner'],

    'GET /owner/claims' => [Review::class, 'claims', 'owner'],
    'POST /owner/claims/review' => [Review::class, 'review', 'owner'],
    'GET /owner/claims/export' => [Review::class, 'exportClaims', 'owner'],
    'GET /owner/redemptions' => [Review::class, 'redemptions', 'owner'],
    'POST /owner/redemptions/resolve' => [Review::class, 'resolve', 'owner'],

    'GET /owner/customers' => [Member::class, 'index', 'owner'],
    'GET /owner/customer' => [Member::class, 'show', 'owner'],
    'POST /owner/customers/status' => [Member::class, 'setStatus', 'owner'],
    'POST /owner/customers/adjust' => [Member::class, 'adjust', 'owner'],
];
