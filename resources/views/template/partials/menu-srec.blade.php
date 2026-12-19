@include('template.partials.menu-financeiro')

@if(auth()->check() && auth()->user()->hasPerfilRegra('regiao-menu-relatorio'))
<li class="menu">
    <a href="#relatorios-gerais-srec" data-toggle="collapse" class="dropdown-toggle"
        aria-expanded="{{ Request::is('regiao/relatorio/*') ? 'true' : 'false' }}">
        <div>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-file-text" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
                <line x1="8" y1="13" x2="16" y2="13"></line>
                <line x1="8" y1="17" x2="16" y2="17"></line>
            </svg>
            <span>{{ __('Relatórios Gerais') }}</span>
        </div>
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-chevron-right" aria-hidden="true">
            <polyline points="9 18 15 12 9 6"></polyline>
        </svg>
    </a>
    <ul class="collapse submenu list-unstyled {{ Request::is('regiao/relatorio/*') ? 'show' : '' }}"
        id="relatorios-gerais-srec" data-parent="#accordionExample">
        @include('template.partials.menu-relatorios-srec')
    </ul>
</li>
@endif

@include('template.partials.menu-aplicacao')

<li class="menu">
    <form id="srec-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>
    <button id="srec-logout-button" type="submit" form="srec-logout-form" class="dropdown-toggle w-100">
        <div>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-log-out" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>{{ __('Sair') }}</span>
        </div>
    </button>
</li>
