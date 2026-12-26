<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('dashboard') }}" class="brand-link">
      <img src="/admin/dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">Моя книга</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">

      <!-- SidebarSearch Form -->
       <div class="form-inline">
        <a href="#" class="brand-link">
          <img src="{{ auth()->user()->avatar_url }}" id="profileImage"  class="brand-image img-circle elevation-3" alt="User Image" style="opacity: .8">
          <span href="#" class="brand-text font-weight-light" x-ref="username">{{ auth()->user()->name }}</span>
        </a>
      </div>

      <!-- Sidebar Menu -->
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
          <!-- Add icons to the links using the .nav-icon class
               with font-awesome or any other icon font library -->

          <li class="nav-item">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->is('home') ? 'active' : '' }}">
              <i class="nav-icon fas fa-tachometer-alt"></i>
              <p>
                Панель
              </p>
            </a>
          </li>

          <li class="nav-item">
            <a href="{{ route('debtors') }}" class="nav-link {{ request()->is('home/debtors') ? 'active' : '' }}">
              <i class="nav-icon fas fa-address-book fa-5x" ></i>
              <p>
                Должники
              </p>
            </a>
          </li>

          <li class="nav-item">
            <a href="{{ route('debtor-report') }}" class="nav-link {{ request()->is('home/debtor_report') ? 'active' : '' }}">
              {{-- <i class="nav-icon fas fa-flag"></i> --}}
              <i class="nav-icon fas fa-chart-pie"></i>
              <p>
                Отчёт
              </p>
            </a>
          </li>

          <li class="nav-item">
            <a href="{{ route('transaction-history') }}" class="nav-link {{ request()->is('home/transactions_history') ? 'active' : '' }}">
              <i class="nav-icon fas fa-credit-card"></i>
              <p>
                История операций
              </p>
            </a>
          </li>

          <li class="nav-item">
            <a href="{{ route('notifications') }}" class="nav-link {{ request()->is('home/notifications') ? 'active' : '' }}">
              <i class="nav-icon far fa-bell"></i>
              <p>
                Уведомления
              </p>
            </a>
          </li>

          @if (auth()->user()?->isAdmin())
          <li class="nav-item">
            <a href="{{ route('users') }}" class="nav-link {{ request()->is('home/users') ? 'active' : '' }}">
              <i class="nav-icon fas fa-users"></i>
              <p>
                Пользователи
              </p>
            </a>
          </li>
          @endif
        </ul>
      </nav>
      <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
  </aside>
