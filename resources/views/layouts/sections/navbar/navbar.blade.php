@php
$containerNav = $containerNav ?? 'container-fluid';
$navbarDetached = ($navbarDetached ?? '');

@endphp

<!-- Navbar -->
@if(isset($navbarDetached) && $navbarDetached == 'navbar-detached')
<nav class="layout-navbar {{$containerNav}} navbar navbar-expand-xl {{$navbarDetached}} align-items-center bg-navbar-theme" id="layout-navbar">
  @endif
  @if(isset($navbarDetached) && $navbarDetached == '')
  <nav class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="{{$containerNav}}">
      @endif

      <!--  Brand demo (display only for navbar-full and hide on below xl) -->
      @if(isset($navbarFull))
      <div class="navbar-brand app-brand demo d-none d-xl-flex py-0 me-4">
        <a href="{{url('/')}}" class="app-brand-link gap-2">
          <span class="app-brand-logo demo">
            @include('_partials.macros',["width"=>25,"withbg"=>'#696cff'])
          </span>
          <span class="app-brand-text demo menu-text fw-bolder">Cutz &amp; Curvz Fitness</span>
        </a>
      </div>
      @endif

      <!-- ! Not required for layout-without-menu -->
      @if(!isset($navbarHideToggle))
      <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0{{ isset($menuHorizontal) ? ' d-xl-none ' : '' }} {{ isset($contentNavbar) ?' d-xl-none ' : '' }}">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
          <i class="bx bx-menu bx-sm"></i>
        </a>
      </div>
      @endif

      @php
        // Breadcrumb and signed-in user (C89, R59).
        $navUser = auth()->user();
        $navRole = $navUser?->getRoleNames()->first() ?? 'Staff';
        $navInitials = \App\Support\Navigation\Breadcrumbs::initials($navUser?->name ?? '');
        $crumbs = \App\Support\Navigation\Breadcrumbs::for(request()->route(), $navUser);
      @endphp
      <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse" style="min-width: 0">

        @if($crumbs)
          <nav aria-label="breadcrumb" class="overflow-hidden me-3" style="min-width: 0">

            {{-- Full trail from tablet width up; phones get the last two crumbs only (a separate list, so no stray separator). --}}
            @foreach(['d-none d-md-flex' => $crumbs, 'd-flex d-md-none' => array_slice($crumbs, -2)] as $listClass => $list)
              <ol class="breadcrumb breadcrumb-style1 mb-0 flex-nowrap {{ $listClass }}">
                @foreach($list as $crumb)
                  <li class="breadcrumb-item text-truncate {{ $loop->last ? 'active' : '' }}" style="min-width: 0" @if($loop->last) aria-current="page" @endif>
                    @if($crumb['icon'] && $loop->first)<i class="{{ trim(str_replace('menu-icon', '', $crumb['icon'])) }} me-1"></i>@endif
                    @if($crumb['url'])
                      <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                      {{ $crumb['label'] }}
                    @endif
                  </li>
                @endforeach
              </ol>
            @endforeach
          </nav>
        @endif

        <ul class="navbar-nav flex-row align-items-center ms-auto flex-shrink-0">

          <!-- User -->
          <li class="nav-item navbar-dropdown dropdown-user dropdown ">
            <a class="nav-link dropdown-toggle hide-arrow d-flex align-items-center" href="javascript:void(0);" data-bs-toggle="dropdown">
              <div class="text-end me-2 d-none d-sm-block lh-sm">
                <span class="fw-semibold d-block text-body">{{ $navUser?->name }}</span>
                <small class="text-muted">{{ $navRole }}</small>
              </div>
              <div class="avatar avatar-online">
                <span class="avatar-initial rounded-circle bg-label-primary">{{ $navInitials }}</span>
              </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a class="dropdown-item" href="javascript:void(0);">
                  <div class="d-flex">
                    <div class="flex-shrink-0 me-3">
                      <div class="avatar avatar-online">
                        <span class="avatar-initial rounded-circle bg-label-primary">{{ $navInitials }}</span>
                      </div>
                    </div>
                    <div class="flex-grow-1">
                      <span class="fw-semibold d-block">{{ $navUser?->name }}</span>
                      <small class="text-muted">{{ $navRole }}</small>
                    </div>
                  </div>
                </a>
              </li>
              <li>
                <div class="dropdown-divider"></div>
              </li>

              <li>
                <form method="POST" action="/logout">
                  @csrf
                <button type="submit" class="dropdown-item">
                  <i class='bx bx-power-off me-2'></i>
                  <span class="align-middle">Log Out</span>
                </button>
                </form>
              </li>
            </ul>
          </li>
          <!--/ User -->
        </ul>
      </div>

      @if(!isset($navbarDetached))
    </div>
    @endif
  </nav>
  <!-- / Navbar -->
