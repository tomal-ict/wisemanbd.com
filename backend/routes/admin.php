<?php

/*
  |--------------------------------------------------------------------------
  | Admin Routes
  |--------------------------------------------------------------------------
  |
  | Here is where you can register admin routes for your application. These
  | routes are loaded by the RouteServiceProvider within a group which
  | contains the "web" middleware group. Now create something great!
  |
 */

Route::post('/update', 'UpdateController@step0')->name('update');
Route::get('/update/step1', 'UpdateController@step1')->name('update.step1');
Route::get('/update/step2', 'UpdateController@step2')->name('update.step2');

Route::get('/admin', 'AdminController@admin_dashboard')->name('admin.dashboard')->middleware(['auth', 'admin']);
Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'admin']], function() {
    //Update Routes

    Route::resource('categories', 'CategoryController');
    Route::get('/categories/edit/{id}', 'CategoryController@edit')->name('categories.edit');
    Route::get('/categories/destroy/{id}', 'CategoryController@destroy')->name('categories.destroy');
    Route::post('/categories/featured', 'CategoryController@updateFeatured')->name('categories.featured');

    Route::resource('brands', 'BrandController');
    Route::get('/brands/edit/{id}', 'BrandController@edit')->name('brands.edit');
    Route::get('/brands/destroy/{id}', 'BrandController@destroy')->name('brands.destroy');

    Route::get('/products/admin', 'ProductController@admin_products')->name('products.admin');
    Route::get('/products/seller', 'ProductController@seller_products')->name('products.seller');
    Route::get('/products/all', 'ProductController@all_products')->name('products.all');
    Route::get('/products/create', 'ProductController@create')->name('products.create');
    Route::get('/products/admin/{id}/edit', 'ProductController@admin_product_edit')->name('products.admin.edit');
    Route::get('/products/seller/{id}/edit', 'ProductController@seller_product_edit')->name('products.seller.edit');
    Route::post('/products/todays_deal', 'ProductController@updateTodaysDeal')->name('products.todays_deal');
    Route::post('/products/new_arrival', 'ProductController@updateNewArrival')->name('products.new_arrival');
    Route::post('/products/featured', 'ProductController@updateFeatured')->name('products.featured');
    Route::post('/products/mega_deal', 'ProductController@updateMegaDeal')->name('products.mega_deal');
    Route::post('/products/approved', 'ProductController@updateProductApproval')->name('products.approved');
    Route::post('/products/get_products_by_subcategory', 'ProductController@get_products_by_subcategory')->name('products.get_products_by_subcategory');
    Route::post('/bulk-product-delete', 'ProductController@bulk_product_delete')->name('bulk-product-delete');



    Route::resource('sellers', 'SellerController');
    Route::get('sellers_ban/{id}', 'SellerController@ban')->name('sellers.ban');
    Route::get('/sellers/destroy/{id}', 'SellerController@destroy')->name('sellers.destroy');
    Route::post('/bulk-seller-delete', 'SellerController@bulk_seller_delete')->name('bulk-seller-delete');
    Route::get('/sellers/view/{id}/verification', 'SellerController@show_verification_request')->name('sellers.show_verification_request');
    Route::get('/sellers/approve/{id}', 'SellerController@approve_seller')->name('sellers.approve');
    Route::get('/sellers/reject/{id}', 'SellerController@reject_seller')->name('sellers.reject');
    Route::get('/sellers/login/{id}', 'SellerController@login')->name('sellers.login');
    Route::post('/sellers/payment_modal', 'SellerController@payment_modal')->name('sellers.payment_modal');
    Route::get('/seller/payments', 'PaymentController@payment_histories')->name('sellers.payment_histories');
    Route::get('/seller/payments/show/{id}', 'PaymentController@show')->name('sellers.payment_history');

    Route::resource('customers', 'CustomerController');
    Route::get('customers_ban/{customer}', 'CustomerController@ban')->name('customers.ban');
    Route::get('/customers/login/{id}', 'CustomerController@login')->name('customers.login');
    Route::get('/customers/destroy/{id}', 'CustomerController@destroy')->name('customers.destroy');
    Route::post('/bulk-customer-delete', 'CustomerController@bulk_customer_delete')->name('bulk-customer-delete');

    Route::get('/newsletter', 'NewsletterController@index')->name('newsletters.index');
    Route::post('/newsletter/send', 'NewsletterController@send')->name('newsletters.send');
    Route::post('/newsletter/test/smtp', 'NewsletterController@testEmail')->name('test.smtp');

    Route::resource('profile', 'ProfileController');

    Route::post('/business-settings/update', 'BusinessSettingsController@update')->name('business_settings.update');

    // SEO & Search Console Automation
    Route::get('/seo', 'SeoController@index')->name('admin.seo.index');
    Route::post('/seo/settings', 'SeoController@updateSettings')->name('admin.seo.update');
    Route::post('/seo/generate', 'SeoController@generateAutoSeo')->name('admin.seo.generate');
    Route::post('/seo/refresh-sitemap', 'SeoController@refreshSitemap')->name('admin.seo.refresh_sitemap');

    // Homepage Manual Reviews Manager
    Route::get('/home-reviews', 'HomeReviewController@index')->name('admin.home_reviews.index');
    Route::post('/home-reviews/update', 'HomeReviewController@update')->name('admin.home_reviews.update');
    Route::post('/home-reviews/toggle', 'HomeReviewController@toggleStatus')->name('admin.home_reviews.toggle');
    Route::post('/business-settings/update/activation', 'BusinessSettingsController@updateActivationSettings')->name('business_settings.update.activation');
    Route::get('/general-setting', 'BusinessSettingsController@general_setting')->name('general_setting.index');
    Route::get('/activation', 'BusinessSettingsController@activation')->name('activation.index');
    Route::get('/payment-method', 'BusinessSettingsController@payment_method')->name('payment_method.index');
    Route::get('/file_system', 'BusinessSettingsController@file_system')->name('file_system.index');
    Route::get('/social-login', 'BusinessSettingsController@social_login')->name('social_login.index');
    Route::get('/smtp-settings', 'BusinessSettingsController@smtp_settings')->name('smtp_settings.index');
    Route::get('/google-analytics', 'BusinessSettingsController@google_analytics')->name('google_analytics.index');
    Route::get('/google-recaptcha', 'BusinessSettingsController@google_recaptcha')->name('google_recaptcha.index');
    Route::get('/google-map', 'BusinessSettingsController@google_map')->name('google-map.index');
    Route::get('/google-firebase', 'BusinessSettingsController@google_firebase')->name('google-firebase.index');

    //Facebook Settings
    Route::get('/facebook-chat', 'BusinessSettingsController@facebook_chat')->name('facebook_chat.index');
    Route::post('/facebook_chat', 'BusinessSettingsController@facebook_chat_update')->name('facebook_chat.update');
    Route::get('/facebook-comment', 'BusinessSettingsController@facebook_comment')->name('facebook-comment');
    Route::post('/facebook-comment', 'BusinessSettingsController@facebook_comment_update')->name('facebook-comment.update');
    Route::post('/facebook_pixel', 'BusinessSettingsController@facebook_pixel_update')->name('facebook_pixel.update');

    //Chatbot Settings
    Route::get('/chatbot', 'BusinessSettingsController@chatbot')->name('chatbot.index');
    Route::post('/chatbot', 'BusinessSettingsController@chatbot_update')->name('chatbot.update');
    Route::get('/chatbot-ai', 'BusinessSettingsController@chatbot_ai')->name('chatbot.ai');
    Route::post('/chatbot-ai', 'BusinessSettingsController@chatbot_ai_update')->name('chatbot_ai.update');

    Route::post('/env_key_update', 'BusinessSettingsController@env_key_update')->name('env_key_update.update');
    Route::post('/payment_method_update', 'BusinessSettingsController@payment_method_update')->name('payment_method.update');
    Route::post('/google_analytics', 'BusinessSettingsController@google_analytics_update')->name('google_analytics.update');
    Route::post('/google_recaptcha', 'BusinessSettingsController@google_recaptcha_update')->name('google_recaptcha.update');
    Route::post('/google-map', 'BusinessSettingsController@google_map_update')->name('google-map.update');
    Route::post('/google-firebase', 'BusinessSettingsController@google_firebase_update')->name('google-firebase.update');
    //Currency
    Route::get('/currency', 'CurrencyController@currency')->name('currency.index');
    Route::post('/currency/update', 'CurrencyController@updateCurrency')->name('currency.update');
    Route::post('/your-currency/update', 'CurrencyController@updateYourCurrency')->name('your_currency.update');
    Route::get('/currency/create', 'CurrencyController@create')->name('currency.create');
    Route::post('/currency/store', 'CurrencyController@store')->name('currency.store');
    Route::post('/currency/currency_edit', 'CurrencyController@edit')->name('currency.edit');
    Route::post('/currency/update_status', 'CurrencyController@update_status')->name('currency.update_status');

    //Tax
    Route::resource('tax', 'TaxController');
    Route::get('/tax/edit/{id}', 'TaxController@edit')->name('tax.edit');
    Route::get('/tax/destroy/{id}', 'TaxController@destroy')->name('tax.destroy');
    Route::post('tax-status', 'TaxController@change_tax_status')->name('taxes.tax-status');


    Route::get('/verification/form', 'BusinessSettingsController@seller_verification_form')->name('seller_verification_form.index');
    Route::post('/verification/form', 'BusinessSettingsController@seller_verification_form_update')->name('seller_verification_form.update');
    Route::get('/vendor_commission', 'BusinessSettingsController@vendor_commission')->name('business_settings.vendor_commission');
    Route::post('/vendor_commission_update', 'BusinessSettingsController@vendor_commission_update')->name('business_settings.vendor_commission.update');

    Route::resource('/languages', 'LanguageController');
    Route::post('/languages/{id}/update', 'LanguageController@update')->name('languages.update');
    Route::get('/languages/destroy/{id}', 'LanguageController@destroy')->name('languages.destroy');
    Route::post('/languages/update_rtl_status', 'LanguageController@update_rtl_status')->name('languages.update_rtl_status');
    Route::post('/languages/key_value_store', 'LanguageController@key_value_store')->name('languages.key_value_store');

    //App Trasnlation
    Route::post('/languages/app-translations/import', 'LanguageController@importEnglishFile')->name('app-translations.import');
    Route::get('/languages/app-translations/show/{id}', 'LanguageController@showAppTranlsationView')->name('app-translations.show');
    Route::post('/languages/app-translations/key_value_store', 'LanguageController@storeAppTranlsation')->name('app-translations.store');
    Route::get('/languages/app-translations/export/{id}', 'LanguageController@exportARBFile')->name('app-translations.export');

    // website setting
    Route::group(['prefix' => 'website'], function() {
        Route::get('/footer', 'WebsiteController@footer')->name('website.footer');
        Route::get('/header', 'WebsiteController@header')->name('website.header');
        Route::get('/appearance', 'WebsiteController@appearance')->name('website.appearance');
        Route::get('/pages', 'WebsiteController@pages')->name('website.pages');
        Route::resource('custom-pages', 'PageController');
        Route::get('/custom-pages/edit/{id}', 'PageController@edit')->name('custom-pages.edit');
        Route::get('/custom-pages/destroy/{id}', 'PageController@destroy')->name('custom-pages.destroy');
    });

    Route::resource('roles', 'RoleController');
    Route::get('/roles/edit/{id}', 'RoleController@edit')->name('roles.edit');
    Route::get('/roles/destroy/{id}', 'RoleController@destroy')->name('roles.destroy');

    Route::resource('staffs', 'StaffController');
    Route::get('/staffs/destroy/{id}', 'StaffController@destroy')->name('staffs.destroy');

    Route::resource('flash_deals', 'FlashDealController');
    Route::get('/flash_deals/edit/{id}', 'FlashDealController@edit')->name('flash_deals.edit');
    Route::get('/flash_deals/destroy/{id}', 'FlashDealController@destroy')->name('flash_deals.destroy');
    Route::post('/flash_deals/update_status', 'FlashDealController@update_status')->name('flash_deals.update_status');
    Route::post('/flash_deals/update_featured', 'FlashDealController@update_featured')->name('flash_deals.update_featured');
    Route::post('/flash_deals/product_discount', 'FlashDealController@product_discount')->name('flash_deals.product_discount');
    Route::post('/flash_deals/product_discount_edit', 'FlashDealController@product_discount_edit')->name('flash_deals.product_discount_edit');

    //Subscribers
    Route::get('/subscribers', 'SubscriberController@index')->name('subscribers.index');
    Route::get('/subscribers/destroy/{id}', 'SubscriberController@destroy')->name('subscriber.destroy');

    // Route::get('/orders', 'OrderController@admin_orders')->name('orders.index.admin');
    // Route::get('/orders/{id}/show', 'OrderController@show')->name('orders.show');
    // Route::get('/sales/{id}/show', 'OrderController@sales_show')->name('sales.show');
    // Route::get('/sales', 'OrderController@sales')->name('sales.index');
    // All Orders
    Route::get('/all_orders', 'OrderController@all_orders')->name('all_orders.index');
    Route::get('/all_orders/{id}/show', 'OrderController@all_orders_show')->name('all_orders.show');

    // Inhouse Orders
    Route::get('/inhouse-orders', 'OrderController@admin_orders')->name('inhouse_orders.index');
    Route::get('/inhouse-orders/{id}/show', 'OrderController@show')->name('inhouse_orders.show');

    // Seller Orders
    Route::get('/seller_orders', 'OrderController@seller_orders')->name('seller_orders.index');
    Route::get('/seller_orders/{id}/show', 'OrderController@seller_orders_show')->name('seller_orders.show');

    Route::post('/bulk-order-status', 'OrderController@bulk_order_status')->name('bulk-order-status');

    // Pathao Courier Routes
    Route::post('/orders/send-to-pathao', 'PathaoController@sendToPathao')->name('orders.send_to_pathao');
    Route::post('/pathao/track', 'PathaoController@track')->name('pathao.track');
    Route::get('/pathao/cities', 'PathaoController@getCities')->name('pathao.cities');
    Route::get('/pathao/zones', 'PathaoController@getZones')->name('pathao.zones');
    Route::get('/pathao/areas', 'PathaoController@getAreas')->name('pathao.areas');

    // RedX Courier Routes
    Route::post('/orders/send-to-redx', 'RedxController@sendToRedx')->name('orders.send_to_redx');
    Route::post('/redx/track', 'RedxController@track')->name('redx.track');
    Route::get('/redx/areas', 'RedxController@getAreas')->name('redx.areas');
    Route::post('/redx/stores', 'RedxController@getStores')->name('redx.stores');


    // Pickup point orders
    Route::get('orders_by_pickup_point', 'OrderController@pickup_point_order_index')->name('pick_up_point.order_index');
    Route::get('/orders_by_pickup_point/{id}/show', 'OrderController@pickup_point_order_sales_show')->name('pick_up_point.order_show');

    Route::get('/orders/destroy/{id}', 'OrderController@destroy')->name('orders.destroy');
    Route::get('/incomplete_orders', 'IncompleteOrderController@index')->name('incomplete_orders.index');
    Route::get('/incomplete_orders/waiting', 'IncompleteOrderController@waiting')->name('incomplete_orders.waiting');
    Route::post('/incomplete_orders/detail', 'IncompleteOrderController@detail')->name('incomplete_orders.detail');
    Route::get('/incomplete_orders/confirm/{id}', 'IncompleteOrderController@confirm')->name('incomplete_orders.confirm');
    Route::get('/incomplete_orders/wait/{id}', 'IncompleteOrderController@wait')->name('incomplete_orders.wait');
    Route::get('/incomplete_orders/back/{id}', 'IncompleteOrderController@backToIncomplete')->name('incomplete_orders.back');
    Route::get('/incomplete_orders/destroy/{id}', 'IncompleteOrderController@destroy')->name('incomplete_orders.destroy');

    //Landing Pages
    Route::get('/landing_pages', 'LandingPageController@index')->name('landing_pages.index');
    Route::get('/landing_pages/create', 'LandingPageController@create')->name('landing_pages.create');
    Route::post('/landing_pages', 'LandingPageController@store')->name('landing_pages.store');
    Route::get('/landing_pages/edit/{id}', 'LandingPageController@edit')->name('landing_pages.edit');
    Route::post('/landing_pages/update/{id}', 'LandingPageController@update')->name('landing_pages.update');
    Route::get('/landing_pages/destroy/{id}', 'LandingPageController@destroy')->name('landing_pages.destroy');
    Route::post('/landing_pages/update_status', 'LandingPageController@update_status')->name('landing_pages.update_status');
    Route::post('/bulk-order-delete', 'OrderController@bulk_order_delete')->name('bulk-order-delete');

    //POS
    Route::get('/pos', 'PosController@register')->name('pos.register');
    Route::post('/pos/products/search', 'PosController@productSearch')->name('pos.products.search');
    Route::post('/pos/store', 'PosController@store')->name('pos.store');
    Route::post('/pos/holds', 'PosController@holdStore')->name('pos.holds.store');
    Route::get('/pos/holds', 'PosController@holds')->name('pos.holds.list');
    Route::get('/pos/holds/destroy/{id}', 'PosController@holdDestroy')->name('pos.holds.destroy');
    Route::get('/pos/sales', 'PosController@sales')->name('pos.sales');
    Route::get('/pos/invoice/{id}', 'PosController@invoice')->name('pos.invoice');
    Route::get('/pos/sales/destroy/{id}', 'PosController@destroy')->name('pos.sales.destroy');
    Route::get('/pos/returns', 'PosController@returns')->name('pos.returns');
    Route::post('/pos/returns/store', 'PosController@returnStore')->name('pos.returns.store');
    Route::post('/pos/returns/items', 'PosController@saleItems')->name('pos.returns.items');
    Route::get('/pos/returns/destroy/{id}', 'PosController@returnDestroy')->name('pos.returns.destroy');

    Route::get('/pos/purchases', 'PosPurchaseController@index')->name('pos.purchases.index');
    Route::get('/pos/purchases/create', 'PosPurchaseController@create')->name('pos.purchases.create');
    Route::post('/pos/purchases', 'PosPurchaseController@store')->name('pos.purchases.store');
    Route::post('/pos/purchases/products/search', 'PosPurchaseController@productSearch')->name('pos.purchases.products.search');
    Route::get('/pos/purchases/{id}', 'PosPurchaseController@show')->name('pos.purchases.show');
    Route::post('/pos/purchases/payment', 'PosPurchaseController@addPayment')->name('pos.purchases.payment');
    Route::get('/pos/purchases/destroy/{id}', 'PosPurchaseController@destroy')->name('pos.purchases.destroy');
    Route::post('/pos/purchases/return', 'PosPurchaseController@returnStore')->name('pos.purchases.return');

    Route::get('/pos/suppliers', 'PosSupplierController@index')->name('pos.suppliers.index');
    Route::post('/pos/suppliers', 'PosSupplierController@store')->name('pos.suppliers.store');
    Route::post('/pos/suppliers/update/{id}', 'PosSupplierController@update')->name('pos.suppliers.update');
    Route::get('/pos/suppliers/destroy/{id}', 'PosSupplierController@destroy')->name('pos.suppliers.destroy');

    Route::get('/pos/supplier-payments', 'PosSupplierPaymentController@index')->name('pos.supplier_payments.index');
    Route::post('/pos/supplier-payments', 'PosSupplierPaymentController@store')->name('pos.supplier_payments.store');
    Route::get('/pos/supplier-payments/destroy/{id}', 'PosSupplierPaymentController@destroy')->name('pos.supplier_payments.destroy');

    Route::get('/pos/customers', 'PosCustomerController@index')->name('pos.customers.index');
    Route::post('/pos/customers', 'PosCustomerController@store')->name('pos.customers.store');
    Route::post('/pos/customers/update/{id}', 'PosCustomerController@update')->name('pos.customers.update');
    Route::get('/pos/customers/destroy/{id}', 'PosCustomerController@destroy')->name('pos.customers.destroy');
    Route::get('/pos/customers/ledger/{id}', 'PosCustomerController@ledger')->name('pos.customers.ledger');

    Route::get('/pos/expenses', 'PosExpenseController@index')->name('pos.expenses.index');
    Route::post('/pos/expenses', 'PosExpenseController@store')->name('pos.expenses.store');
    Route::get('/pos/expenses/destroy/{id}', 'PosExpenseController@destroy')->name('pos.expenses.destroy');
    Route::post('/pos/expenses/categories', 'PosExpenseController@categoryStore')->name('pos.expense_categories.store');
    Route::get('/pos/expenses/categories/destroy/{id}', 'PosExpenseController@categoryDestroy')->name('pos.expense_categories.destroy');

    Route::get('/pos/reports', 'PosReportController@index')->name('pos.reports.index');
    Route::get('/pos/reports/profit-loss', 'PosReportController@profitLoss')->name('pos.reports.profit_loss');
    Route::get('/pos/reports/dues', 'PosReportController@dues')->name('pos.reports.dues');

    Route::get('/pos/inventory', 'PosInventoryController@index')->name('pos.inventory.index');
    Route::post('/pos/inventory/adjust', 'PosInventoryController@adjustmentStore')->name('pos.inventory.adjust');

    Route::post('/pay_to_seller', 'CommissionController@pay_to_seller')->name('commissions.pay_to_seller');

    //Reports
    Route::get('/stock_report', 'ReportController@stock_report')->name('stock_report.index');
    Route::get('/in_house_sale_report', 'ReportController@in_house_sale_report')->name('in_house_sale_report.index');
    Route::get('/seller_sale_report', 'ReportController@seller_sale_report')->name('seller_sale_report.index');
    Route::get('/wish_report', 'ReportController@wish_report')->name('wish_report.index');
    Route::get('/user_search_report', 'ReportController@user_search_report')->name('user_search_report.index');
    Route::get('/wallet-history', 'ReportController@wallet_transaction_history')->name('wallet-history.index');

    //Blog Section
    Route::resource('blog-category', 'BlogCategoryController');
    Route::get('/blog-category/destroy/{id}', 'BlogCategoryController@destroy')->name('blog-category.destroy');
    Route::resource('blog', 'BlogController');
    Route::get('/blog/destroy/{id}', 'BlogController@destroy')->name('blog.destroy');
    Route::post('/blog/change-status', 'BlogController@change_status')->name('blog.change-status');

    //Coupons
    Route::resource('coupon', 'CouponController');
    Route::get('/coupon/destroy/{id}', 'CouponController@destroy')->name('coupon.destroy');

    //Reviews
    Route::get('/reviews', 'ReviewController@index')->name('reviews.index');
    Route::post('/reviews/published', 'ReviewController@updatePublished')->name('reviews.published');

    //Support_Ticket
    Route::get('support_ticket/', 'SupportTicketController@admin_index')->name('support_ticket.admin_index');
    Route::get('support_ticket/{id}/show', 'SupportTicketController@admin_show')->name('support_ticket.admin_show');
    Route::post('support_ticket/reply', 'SupportTicketController@admin_store')->name('support_ticket.admin_store');

    //Pickup_Points
    Route::resource('pick_up_points', 'PickupPointController');
    Route::get('/pick_up_points/edit/{id}', 'PickupPointController@edit')->name('pick_up_points.edit');
    Route::get('/pick_up_points/destroy/{id}', 'PickupPointController@destroy')->name('pick_up_points.destroy');

    //conversation of seller customer
    Route::get('conversations', 'ConversationController@admin_index')->name('conversations.admin_index');
    Route::get('conversations/{id}/show', 'ConversationController@admin_show')->name('conversations.admin_show');

    Route::post('/sellers/profile_modal', 'SellerController@profile_modal')->name('sellers.profile_modal');
    Route::post('/sellers/approved', 'SellerController@updateApproved')->name('sellers.approved');

    Route::resource('attributes', 'AttributeController');
    Route::get('/attributes/edit/{id}', 'AttributeController@edit')->name('attributes.edit');
    Route::get('/attributes/destroy/{id}', 'AttributeController@destroy')->name('attributes.destroy');

    //Attribute Value
    Route::post('/store-attribute-value', 'AttributeController@store_attribute_value')->name('store-attribute-value');
    Route::get('/edit-attribute-value/{id}', 'AttributeController@edit_attribute_value')->name('edit-attribute-value');
    Route::post('/update-attribute-value/{id}', 'AttributeController@update_attribute_value')->name('update-attribute-value');
    Route::get('/destroy-attribute-value/{id}', 'AttributeController@destroy_attribute_value')->name('destroy-attribute-value');

    //Colors
Route::get('/colors', 'AttributeController@colors')->name('colors');
Route::post('/colors/store', 'AttributeController@store_color')->name('colors.store');
Route::get('/colors/edit/{id}', 'AttributeController@edit_color')->name('colors.edit');
Route::post('/colors/update/{id}', 'AttributeController@update_color')->name('colors.update');
Route::get('/colors/destroy/{id}', 'AttributeController@destroy_color')->name('colors.destroy');
//Sizes
Route::get('/sizes', 'AttributeController@sizes')->name('sizes');
Route::post('/sizes/store', 'AttributeController@store_size')->name('sizes.store');
Route::get('/sizes/edit/{id}', 'AttributeController@edit_size')->name('sizes.edit');
Route::post('/sizes/update/{id}', 'AttributeController@update_size')->name('sizes.update');
Route::get('/sizes/destroy/{id}', 'AttributeController@destroy_size')->name('sizes.destroy');

    Route::resource('addons', 'AddonController');
    Route::post('/addons/activation', 'AddonController@activation')->name('addons.activation');

    Route::get('/customer-bulk-upload/index', 'CustomerBulkUploadController@index')->name('customer_bulk_upload.index');
    Route::post('/bulk-user-upload', 'CustomerBulkUploadController@user_bulk_upload')->name('bulk_user_upload');
    Route::post('/bulk-customer-upload', 'CustomerBulkUploadController@customer_bulk_file')->name('bulk_customer_upload');
    Route::get('/user', 'CustomerBulkUploadController@pdf_download_user')->name('pdf.download_user');
    //Customer Package

    Route::resource('customer_packages', 'CustomerPackageController');
    Route::get('/customer_packages/edit/{id}', 'CustomerPackageController@edit')->name('customer_packages.edit');
    Route::get('/customer_packages/destroy/{id}', 'CustomerPackageController@destroy')->name('customer_packages.destroy');

    //Classified Products
    Route::get('/classified_products', 'CustomerProductController@customer_product_index')->name('classified_products');
    Route::post('/classified_products/published', 'CustomerProductController@updatePublished')->name('classified_products.published');

    //Shipping Configuration
    Route::get('/shipping_configuration', 'BusinessSettingsController@shipping_configuration')->name('shipping_configuration.index');
    Route::post('/shipping_configuration/update', 'BusinessSettingsController@shipping_configuration_update')->name('shipping_configuration.update');

    //Pathao Courier Configuration
    Route::get('/pathao-configuration', 'BusinessSettingsController@pathao_configuration')->name('pathao_configuration.index');

    //RedX Courier Configuration
    Route::get('/redx-configuration', 'RedxController@configuration')->name('redx_configuration.index');

    // Route::resource('pages', 'PageController');
    // Route::get('/pages/destroy/{id}', 'PageController@destroy')->name('pages.destroy');

    Route::resource('countries', 'CountryController');
    Route::post('/countries/status', 'CountryController@updateStatus')->name('countries.status');

    Route::resource('states','StateController');
	Route::post('/states/status', 'StateController@updateStatus')->name('states.status');

    Route::resource('cities', 'CityController');
    Route::get('/cities/edit/{id}', 'CityController@edit')->name('cities.edit');
    Route::get('/cities/destroy/{id}', 'CityController@destroy')->name('cities.destroy');
    Route::post('/cities/status', 'CityController@updateStatus')->name('cities.status');

    Route::view('/system/update', 'backend.system.update')->name('system_update');
    Route::view('/system/server-status', 'backend.system.server_status')->name('system_server');

    // Database Sync
    Route::get('/system/database-sync', 'DatabaseSyncController@index')->name('database_sync.index');
    Route::post('/system/database-sync/export', 'DatabaseSyncController@export')->name('database_sync.export');
    Route::post('/system/database-sync/run', 'DatabaseSyncController@run')->name('database_sync.run');

    // uploaded files
    Route::any('/uploaded-files/file-info', 'AizUploadController@file_info')->name('uploaded-files.info');
    Route::resource('/uploaded-files', 'AizUploadController');
    Route::get('/uploaded-files/destroy/{id}', 'AizUploadController@destroy')->name('uploaded-files.destroy');

    Route::get('/all-notification', 'NotificationController@index')->name('admin.all-notification');

    Route::get('/cache-cache', 'AdminController@clearCache')->name('cache.clear');
});
