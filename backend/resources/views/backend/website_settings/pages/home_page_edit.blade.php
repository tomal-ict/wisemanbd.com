@extends('backend.layouts.app')
@section('content')

<div class="row">
	<div class="col-xl-10 mx-auto">
		<h6 class="fw-600">{{ translate('Home Page Settings') }}</h6>

		{{-- Home Slider --}}
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">{{ translate('Home Slider') }}</h6>
			</div>
			<div class="card-body">
				<div class="alert alert-info">
					{{ translate('We have limited banner height to maintain UI. We had to crop from both left & right side in view for different devices to make it responsive. Before designing banner keep these points in mind.') }}
					<br><br>
					<b>{{ translate('Image Guidelines:') }}</b><br>
					&bull; {{ translate('Recommended size') }}: 1920 x 540 px {{ translate('(current banner size') }}: 540 x 210 px)<br>
					&bull; {{ translate('Allowed formats') }}: JPG, JPEG, PNG, WEBP, SVG, GIF<br>
					&bull; {{ translate('Max file size') }}: 2 MB (2048 KB)
				</div>
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label>{{ translate('Photos & Links') }}</label>
						<div class="home-slider-target">
							<input type="hidden" name="types[]" value="home_slider_images">
							<input type="hidden" name="types[]" value="home_slider_links">
							@if (get_setting('home_slider_images') != null)
								@foreach (json_decode(get_setting('home_slider_images'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col-md-5">
											<div class="form-group">
												<div class="input-group" data-toggle="aizuploader" data-type="image">
					                                <div class="input-group-prepend">
					                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
					                                </div>
					                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
													<input type="hidden" name="types[]" value="home_slider_images">
					                                <input type="hidden" name="home_slider_images[]" class="selected-files" value="{{ json_decode(get_setting('home_slider_images'), true)[$key] }}">
					                            </div>
					                            <div class="file-preview box sm">
					                            </div>
				                            </div>
										</div>
										<div class="col-md">
											<div class="form-group">
												<input type="hidden" name="types[]" value="home_slider_links">
												<input type="text" class="form-control" placeholder="http://" name="home_slider_links[]" value="{{ json_decode(get_setting('home_slider_links'), true)[$key] }}">
											</div>
										</div>
										<div class="col-md-auto">
											<div class="form-group">
												<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
													<i class="las la-times"></i>
												</button>
											</div>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col-md-5">
									<div class="form-group">
										<div class="input-group" data-toggle="aizuploader" data-type="image">
											<div class="input-group-prepend">
												<div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
											</div>
											<div class="form-control file-amount">{{ translate('Choose File') }}</div>
											<input type="hidden" name="types[]" value="home_slider_images">
											<input type="hidden" name="home_slider_images[]" class="selected-files">
										</div>
										<div class="file-preview box sm">
										</div>
									</div>
								</div>
								<div class="col-md">
									<div class="form-group">
										<input type="hidden" name="types[]" value="home_slider_links">
										<input type="text" class="form-control" placeholder="http://" name="home_slider_links[]">
									</div>
								</div>
								<div class="col-md-auto">
									<div class="form-group">
										<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
											<i class="las la-times"></i>
										</button>
									</div>
								</div>
							</div>'
							data-target=".home-slider-target">
							{{ translate('Add New') }}
						</button>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>

		{{-- Home Banner 1 --}}
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">{{ translate('Home Banner 1 (Max 3)') }}</h6>
			</div>
			<div class="card-body">
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label>{{ translate('Banner & Links') }}</label>
						<small class="form-text text-muted mb-2">
							{{ translate('Image Guidelines') }}: {{ translate('Recommended size') }}: 768 x 222 px ({{ translate('current banner size') }}) &bull; {{ translate('Allowed formats') }}: JPG, JPEG, PNG, WEBP, SVG, GIF &bull; {{ translate('Max file size') }}: 2 MB (2048 KB)
						</small>
						<div class="form-group row gutters-5 align-items-center mb-3">
							<label class="col-md-4 col-form-label mb-0">{{ translate('Banners per row') }}</label>
							<div class="col-md-2">
								<input type="hidden" name="types[]" value="home_banner1_per_row">
								<input type="number" class="form-control" min="1" max="3" name="home_banner1_per_row" value="{{ get_setting('home_banner1_per_row', 3) }}">
							</div>
							<small class="col-md ml-0 pl-0 text-muted">{{ translate('1 = full width, 2 = side by side, 3 = three in a row') }}</small>
						</div>
						<div class="home-banner1-target">
							<input type="hidden" name="types[]" value="home_banner1_images">
							<input type="hidden" name="types[]" value="home_banner1_links">
							@if (get_setting('home_banner1_images') != null)
								@foreach (json_decode(get_setting('home_banner1_images'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col-md-5">
											<div class="form-group">
												<div class="input-group" data-toggle="aizuploader" data-type="image">
					                                <div class="input-group-prepend">
					                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
					                                </div>
					                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
													<input type="hidden" name="types[]" value="home_banner1_images">
					                                <input type="hidden" name="home_banner1_images[]" class="selected-files" value="{{ json_decode(get_setting('home_banner1_images'), true)[$key] }}">
					                            </div>
					                            <div class="file-preview box sm">
					                            </div>
				                            </div>
										</div>
										<div class="col-md">
											<div class="form-group">
												<input type="hidden" name="types[]" value="home_banner1_links">
												<input type="text" class="form-control" placeholder="http://" name="home_banner1_links[]" value="{{ json_decode(get_setting('home_banner1_links'), true)[$key] }}">
											</div>
										</div>
										<div class="col-md-auto">
											<div class="form-group">
												<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
													<i class="las la-times"></i>
												</button>
											</div>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col-md-5">
									<div class="form-group">
										<div class="input-group" data-toggle="aizuploader" data-type="image">
											<div class="input-group-prepend">
												<div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
											</div>
											<div class="form-control file-amount">{{ translate('Choose File') }}</div>
											<input type="hidden" name="types[]" value="home_banner1_images">
											<input type="hidden" name="home_banner1_images[]" class="selected-files">
										</div>
										<div class="file-preview box sm">
										</div>
									</div>
								</div>
								<div class="col-md">
									<div class="form-group">
										<input type="hidden" name="types[]" value="home_banner1_links">
										<input type="text" class="form-control" placeholder="http://" name="home_banner1_links[]">
									</div>
								</div>
								<div class="col-md-auto">
									<div class="form-group">
										<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
											<i class="las la-times"></i>
										</button>
									</div>
								</div>
							</div>'
data-target=".home-banner1-target">
						{{ translate('Add New') }}
					</button>
					</div>
					<div class="form-group">
						<label>{{ translate('Select Categories (Show Below This Banner on Homepage)') }}</label>
						<small class="form-text text-muted mb-2">{{ translate('Add one or more categories. Selected categories appear on the homepage below this banner, 4 per row (fifth and later ones wrap to the next line).') }}</small>
						<div class="home-banner1-categories-target">
							<input type="hidden" name="types[]" value="home_banner1_categories">
							@if (get_setting('home_banner1_categories') != null)
								@foreach (json_decode(get_setting('home_banner1_categories'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col">
											<div class="form-group">
												<select class="form-control aiz-selectpicker" name="home_banner1_categories[]" data-live-search="true" data-selected="{{ $value }}" required>
													@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
														<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
														@foreach ($category->childrenCategories as $childCategory)
															@include('categories.child_category', ['child_category' => $childCategory])
														@endforeach
													@endforeach
												</select>
											</div>
										</div>
										<div class="col-auto">
											<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
												<i class="las la-times"></i>
											</button>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col">
									<div class="form-group">
										<select class="form-control aiz-selectpicker" name="home_banner1_categories[]" data-live-search="true" required>
											@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
												<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
												@foreach ($category->childrenCategories as $childCategory)
													@include('categories.child_category', ['child_category' => $childCategory])
												@endforeach
											@endforeach
										</select>
									</div>
								</div>
								<div class="col-auto">
									<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
										<i class="las la-times"></i>
									</button>
								</div>
							</div>'
							data-target=".home-banner1-categories-target"
						>
							{{ translate('Add New') }}
						</button>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>

		{{-- Home Banner 2 --}}
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">{{ translate('Home Banner 2 (Max 3)') }}</h6>
			</div>
			<div class="card-body">
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label>{{ translate('Banner & Links') }}</label>
						<small class="form-text text-muted mb-2">
							{{ translate('Image Guidelines') }}: {{ translate('Recommended size') }}: 768 x 222 px ({{ translate('current banner size') }}) &bull; {{ translate('Allowed formats') }}: JPG, JPEG, PNG, WEBP, SVG, GIF &bull; {{ translate('Max file size') }}: 2 MB (2048 KB)
						</small>
						<div class="form-group row gutters-5 align-items-center mb-3">
							<label class="col-md-4 col-form-label mb-0">{{ translate('Banners per row') }}</label>
							<div class="col-md-2">
								<input type="hidden" name="types[]" value="home_banner2_per_row">
								<input type="number" class="form-control" min="1" max="3" name="home_banner2_per_row" value="{{ get_setting('home_banner2_per_row', 3) }}">
							</div>
							<small class="col-md ml-0 pl-0 text-muted">{{ translate('1 = full width, 2 = side by side, 3 = three in a row') }}</small>
						</div>
						<div class="home-banner2-target">
							<input type="hidden" name="types[]" value="home_banner2_images">
							<input type="hidden" name="types[]" value="home_banner2_links">
							@if (get_setting('home_banner2_images') != null)
								@foreach (json_decode(get_setting('home_banner2_images'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col-md-5">
											<div class="form-group">
												<div class="input-group" data-toggle="aizuploader" data-type="image">
					                                <div class="input-group-prepend">
					                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
					                                </div>
					                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
													<input type="hidden" name="types[]" value="home_banner2_images">
					                                <input type="hidden" name="home_banner2_images[]" class="selected-files" value="{{ json_decode(get_setting('home_banner2_images'), true)[$key] }}">
					                            </div>
					                            <div class="file-preview box sm">
					                            </div>
				                            </div>
										</div>
										<div class="col-md">
											<div class="form-group">
												<input type="hidden" name="types[]" value="home_banner2_links">
												<input type="text" class="form-control" placeholder="http://" name="home_banner2_links[]" value="{{ json_decode(get_setting('home_banner2_links'), true)[$key] }}">
											</div>
										</div>
										<div class="col-md-auto">
											<div class="form-group">
												<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
													<i class="las la-times"></i>
												</button>
											</div>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col-md-5">
									<div class="form-group">
										<div class="input-group" data-toggle="aizuploader" data-type="image">
											<div class="input-group-prepend">
												<div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
											</div>
											<div class="form-control file-amount">{{ translate('Choose File') }}</div>
											<input type="hidden" name="types[]" value="home_banner2_images">
											<input type="hidden" name="home_banner2_images[]" class="selected-files">
										</div>
										<div class="file-preview box sm">
										</div>
									</div>
								</div>
								<div class="col-md">
									<div class="form-group">
										<input type="hidden" name="types[]" value="home_banner2_links">
										<input type="text" class="form-control" placeholder="http://" name="home_banner2_links[]">
									</div>
								</div>
								<div class="col-md-auto">
									<div class="form-group">
										<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
											<i class="las la-times"></i>
										</button>
									</div>
								</div>
							</div>'
data-target=".home-banner2-target">
						{{ translate('Add New') }}
					</button>
					</div>
					<div class="form-group">
						<label>{{ translate('Select Categories (Show Below This Banner on Homepage)') }}</label>
						<small class="form-text text-muted mb-2">{{ translate('Add one or more categories. Selected categories appear on the homepage below this banner, 4 per row (fifth and later ones wrap to the next line).') }}</small>
						<div class="home-banner2-categories-target">
							<input type="hidden" name="types[]" value="home_banner2_categories">
							@if (get_setting('home_banner2_categories') != null)
								@foreach (json_decode(get_setting('home_banner2_categories'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col">
											<div class="form-group">
												<select class="form-control aiz-selectpicker" name="home_banner2_categories[]" data-live-search="true" data-selected="{{ $value }}" required>
													@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
														<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
														@foreach ($category->childrenCategories as $childCategory)
															@include('categories.child_category', ['child_category' => $childCategory])
														@endforeach
													@endforeach
												</select>
											</div>
										</div>
										<div class="col-auto">
											<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
												<i class="las la-times"></i>
											</button>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col">
									<div class="form-group">
										<select class="form-control aiz-selectpicker" name="home_banner2_categories[]" data-live-search="true" required>
											@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
												<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
												@foreach ($category->childrenCategories as $childCategory)
													@include('categories.child_category', ['child_category' => $childCategory])
												@endforeach
											@endforeach
										</select>
									</div>
								</div>
								<div class="col-auto">
									<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
										<i class="las la-times"></i>
									</button>
								</div>
							</div>'
							data-target=".home-banner2-categories-target"
						>
							{{ translate('Add New') }}
						</button>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>

		{{-- Home categories--}}
		<div class="card">
			<div class="card-header d-flex justify-content-between align-items-center">
				<h6 class="mb-0">{{ translate('Home Categories & Featured Sections') }}</h6>
				<small class="text-muted">{{ translate('Arrange display order with Up / Down arrows') }}</small>
			</div>
			<div class="card-body">
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label>{{ translate('Sections & Categories') }}</label>
						<small class="form-text text-muted mb-3 d-block">
							{{ translate('You can select any homepage section (Shop by Category, New Arrivals, 11.11 Mega Sale, Featured Products, Best Selling) or individual Product Categories. Use Up (▲) and Down (▼) buttons on each row to set their display sequence on your homepage.') }}
						</small>
						<div class="home-categories-target">
							<input type="hidden" name="types[]" value="home_categories">
							@if (get_setting('home_categories') != null)
								@foreach (json_decode(get_setting('home_categories'), true) as $key => $val)
									<div class="row gutters-5 mb-2 align-items-center">
										<div class="col">
											<div class="form-group mb-0">
												<select class="form-control aiz-selectpicker" name="home_categories[]" data-live-search="true" data-selected="{{ $val }}" required>
													<optgroup label="{{ translate('Featured Homepage Sections') }}">
														<option value="shop_by_category" {{ in_array((string)$val, ['shop_by_category', 'categories']) ? 'selected' : '' }}>🗂️ {{ translate('Shop by Category') }}</option>
														<option value="new_arrivals" {{ (string)$val === 'new_arrivals' ? 'selected' : '' }}>⭐ {{ translate('New Arrivals') }}</option>
														<option value="todays_deal" {{ (string)$val === 'todays_deal' ? 'selected' : '' }}>💥 {{ translate('Todays Deal') }}</option>
														<option value="mega_deals" {{ in_array((string)$val, ['mega_deals', 'flash_deal']) ? 'selected' : '' }}>⚡ {{ translate('11.11 Mega Sale / Mega Deals') }}</option>
														<option value="featured_products" {{ (string)$val === 'featured_products' ? 'selected' : '' }}>💎 {{ translate('Featured Products') }}</option>
														<option value="best_selling" {{ (string)$val === 'best_selling' ? 'selected' : '' }}>🔥 {{ translate('Best Selling') }}</option>
													</optgroup>
													<optgroup label="{{ translate('Product Categories') }}">
														@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
															<option value="{{ $category->id }}" {{ (string)$val === (string)$category->id ? 'selected' : '' }}>{{ $category->getTranslation('name') }}</option>
															@foreach ($category->childrenCategories as $childCategory)
																@include('categories.child_category', ['child_category' => $childCategory])
															@endforeach
														@endforeach
													</optgroup>
					                            </select>
											</div>
										</div>
										<div class="col-auto d-flex align-items-center">
											<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-primary mr-1 btn-move-up" title="{{ translate('Move Up') }}">
												<i class="las la-arrow-up"></i>
											</button>
											<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-primary mr-1 btn-move-down" title="{{ translate('Move Down') }}">
												<i class="las la-arrow-down"></i>
											</button>
											<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row" title="{{ translate('Remove') }}">
												<i class="las la-times"></i>
											</button>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm mt-2"
							id="add-home-category">
							<i class="las la-plus mr-1"></i>{{ translate('Add New') }}
						</button>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>


		{{-- Home Banner 3 --}}
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">{{ translate('Home Banner 3 (Max 3)') }}</h6>
			</div>
			<div class="card-body">
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group">
						<label>{{ translate('Banner & Links') }}</label>
						<small class="form-text text-muted mb-2">
							{{ translate('Image Guidelines') }}: {{ translate('Recommended size') }}: 768 x 222 px ({{ translate('current banner size') }}) &bull; {{ translate('Allowed formats') }}: JPG, JPEG, PNG, WEBP, SVG, GIF &bull; {{ translate('Max file size') }}: 2 MB (2048 KB)
						</small>
						<div class="form-group row gutters-5 align-items-center mb-3">
							<label class="col-md-4 col-form-label mb-0">{{ translate('Banners per row') }}</label>
							<div class="col-md-2">
								<input type="hidden" name="types[]" value="home_banner3_per_row">
								<input type="number" class="form-control" min="1" max="3" name="home_banner3_per_row" value="{{ get_setting('home_banner3_per_row', 3) }}">
							</div>
							<small class="col-md ml-0 pl-0 text-muted">{{ translate('1 = full width, 2 = side by side, 3 = three in a row') }}</small>
						</div>
						<div class="home-banner3-target">
							<input type="hidden" name="types[]" value="home_banner3_images">
							<input type="hidden" name="types[]" value="home_banner3_links">
							@if (get_setting('home_banner3_images') != null)
								@foreach (json_decode(get_setting('home_banner3_images'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col-md-5">
											<div class="form-group">
												<div class="input-group" data-toggle="aizuploader" data-type="image">
					                                <div class="input-group-prepend">
					                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
					                                </div>
					                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
													<input type="hidden" name="types[]" value="home_banner3_images">
					                                <input type="hidden" name="home_banner3_images[]" class="selected-files" value="{{ json_decode(get_setting('home_banner3_images'), true)[$key] }}">
					                            </div>
					                            <div class="file-preview box sm">
					                            </div>
				                            </div>
										</div>
										<div class="col-md">
											<div class="form-group">
												<input type="hidden" name="types[]" value="home_banner3_links">
												<input type="text" class="form-control" placeholder="http://" name="home_banner3_links[]" value="{{ json_decode(get_setting('home_banner3_links'), true)[$key] }}">
											</div>
										</div>
										<div class="col-md-auto">
											<div class="form-group">
												<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
													<i class="las la-times"></i>
												</button>
											</div>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col-md-5">
									<div class="form-group">
										<div class="input-group" data-toggle="aizuploader" data-type="image">
											<div class="input-group-prepend">
												<div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse')}}</div>
											</div>
											<div class="form-control file-amount">{{ translate('Choose File') }}</div>
											<input type="hidden" name="types[]" value="home_banner3_images">
											<input type="hidden" name="home_banner3_images[]" class="selected-files">
										</div>
										<div class="file-preview box sm">
										</div>
									</div>
								</div>
								<div class="col-md">
									<div class="form-group">
										<input type="hidden" name="types[]" value="home_banner3_links">
										<input type="text" class="form-control" placeholder="http://" name="home_banner3_links[]">
									</div>
								</div>
								<div class="col-md-auto">
									<div class="form-group">
										<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
											<i class="las la-times"></i>
										</button>
									</div>
								</div>
							</div>'
data-target=".home-banner3-target">
						{{ translate('Add New') }}
					</button>
					</div>
					<div class="form-group">
						<label>{{ translate('Select Categories (Show Below This Banner on Homepage)') }}</label>
						<small class="form-text text-muted mb-2">{{ translate('Add one or more categories. Selected categories appear on the homepage below this banner, 4 per row (fifth and later ones wrap to the next line).') }}</small>
						<div class="home-banner3-categories-target">
							<input type="hidden" name="types[]" value="home_banner3_categories">
							@if (get_setting('home_banner3_categories') != null)
								@foreach (json_decode(get_setting('home_banner3_categories'), true) as $key => $value)
									<div class="row gutters-5">
										<div class="col">
											<div class="form-group">
												<select class="form-control aiz-selectpicker" name="home_banner3_categories[]" data-live-search="true" data-selected="{{ $value }}" required>
													@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
														<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
														@foreach ($category->childrenCategories as $childCategory)
															@include('categories.child_category', ['child_category' => $childCategory])
														@endforeach
													@endforeach
												</select>
											</div>
										</div>
										<div class="col-auto">
											<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
												<i class="las la-times"></i>
											</button>
										</div>
									</div>
								@endforeach
							@endif
						</div>
						<button
							type="button"
							class="btn btn-soft-secondary btn-sm"
							data-toggle="add-more"
							data-content='
							<div class="row gutters-5">
								<div class="col">
									<div class="form-group">
										<select class="form-control aiz-selectpicker" name="home_banner3_categories[]" data-live-search="true" required>
											@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
												<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
												@foreach ($category->childrenCategories as $childCategory)
													@include('categories.child_category', ['child_category' => $childCategory])
												@endforeach
											@endforeach
										</select>
									</div>
								</div>
								<div class="col-auto">
									<button type="button" class="mt-1 btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row">
										<i class="las la-times"></i>
									</button>
								</div>
							</div>'
							data-target=".home-banner3-categories-target"
						>
							{{ translate('Add New') }}
						</button>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>

		

		{{-- Top 10 --}}
		<div class="card">
			<div class="card-header">
				<h6 class="mb-0">{{ translate('Top 10') }}</h6>
			</div>
			<div class="card-body">
				<form action="{{ route('business_settings.update') }}" method="POST" enctype="multipart/form-data">
					@csrf
					<div class="form-group row">
						<label class="col-md-2 col-from-label">{{translate('Top Categories (Max 10)')}}</label>
						<div class="col-md-10">
							<input type="hidden" name="types[]" value="top10_categories">
							<select name="top10_categories[]" class="form-control aiz-selectpicker" multiple data-max-options="10" data-live-search="true" data-selected="{{ get_setting('top10_categories') }}">
								@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
									<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
									@foreach ($category->childrenCategories as $childCategory)
										@include('categories.child_category', ['child_category' => $childCategory])
									@endforeach
								@endforeach
							</select>
						</div>
					</div>
					<div class="form-group row">
						<label class="col-md-2 col-from-label">{{translate('Top Brands (Max 10)')}}</label>
						<div class="col-md-10">
							<input type="hidden" name="types[]" value="top10_brands">
							<select name="top10_brands[]" class="form-control aiz-selectpicker" multiple data-max-options="10" data-live-search="true" data-selected="{{ get_setting('top10_brands') }}">
								@foreach (\App\Models\Brand::all() as $key => $brand)
									<option value="{{ $brand->id }}">{{ $brand->getTranslation('name') }}</option>
								@endforeach
							</select>
						</div>
					</div>
					<div class="text-right">
						<button type="submit" class="btn btn-primary">{{ translate('Update') }}</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<template id="home-category-row-template">
	<div class="row gutters-5 mb-2 align-items-center">
		<div class="col">
			<div class="form-group mb-0">
				<select class="form-control aiz-selectpicker" name="home_categories[]" data-live-search="true" required>
					<optgroup label="{{ translate('Featured Homepage Sections') }}">
						<option value="shop_by_category">🗂️ {{ translate('Shop by Category') }}</option>
						<option value="new_arrivals">⭐ {{ translate('New Arrivals') }}</option>
						<option value="todays_deal">💥 {{ translate('Todays Deal') }}</option>
						<option value="mega_deals">⚡ {{ translate('11.11 Mega Sale / Mega Deals') }}</option>
						<option value="featured_products">💎 {{ translate('Featured Products') }}</option>
						<option value="best_selling">🔥 {{ translate('Best Selling') }}</option>
					</optgroup>
					<optgroup label="{{ translate('Product Categories') }}">
						@foreach (\App\Models\Category::where('parent_id', 0)->with('childrenCategories')->get() as $category)
							<option value="{{ $category->id }}">{{ $category->getTranslation('name') }}</option>
							@foreach ($category->childrenCategories as $childCategory)
								@include('categories.child_category', ['child_category' => $childCategory])
							@endforeach
						@endforeach
					</optgroup>
				</select>
			</div>
		</div>
		<div class="col-auto d-flex align-items-center">
			<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-primary mr-1 btn-move-up" title="{{ translate('Move Up') }}">
				<i class="las la-arrow-up"></i>
			</button>
			<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-primary mr-1 btn-move-down" title="{{ translate('Move Down') }}">
				<i class="las la-arrow-down"></i>
			</button>
			<button type="button" class="btn btn-icon btn-circle btn-sm btn-soft-danger" data-toggle="remove-parent" data-parent=".row" title="{{ translate('Remove') }}">
				<i class="las la-times"></i>
			</button>
		</div>
	</div>
</template>

@endsection

@section('script')
    <script type="text/javascript">
		$(document).ready(function(){
		    AIZ.plugins.bootstrapSelect('refresh');
		});

		$('#add-home-category').on('click', function(e){
		    e.preventDefault();
		    var template = document.getElementById('home-category-row-template');
		    if (template) {
		        var clone = document.importNode(template.content, true);
		        document.querySelector('.home-categories-target').appendChild(clone);
		        AIZ.plugins.bootstrapSelect();
		    }
		});

		$(document).on('click', '.home-categories-target .btn-move-up', function(e){
		    e.preventDefault();
		    var $row = $(this).closest('.row.gutters-5');
		    var $prev = $row.prev('.row.gutters-5');
		    if ($prev.length) {
		        $row.insertBefore($prev);
		    }
		});

		$(document).on('click', '.home-categories-target .btn-move-down', function(e){
		    e.preventDefault();
		    var $row = $(this).closest('.row.gutters-5');
		    var $next = $row.next('.row.gutters-5');
		    if ($next.length) {
		        $row.insertAfter($next);
		    }
		});
    </script>
@endsection
