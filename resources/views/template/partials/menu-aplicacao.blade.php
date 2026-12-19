             <li class="menu menu-heading">
                 <div class="heading"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" class="feather feather-circle">
                         <circle cx="12" cy="12" r="10"></circle>
                     </svg><span>{{ __('APLICAÇÃO') }}</span></div>
             </li>

             <li class="menu">
                 <a target="_blank" href="{{ route('selecionarPerfil') }}" aria-expanded="false"
                     class="dropdown-toggle">
                     <div class="">
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-map">
                             <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                             <line x1="8" y1="2" x2="8" y2="18"></line>
                             <line x1="16" y1="6" x2="16" y2="22"></line>
                         </svg>
                         <span>{{ __('Trocar Instituição') }}</span>
                     </div>
                 </a>
             </li>

             <li class="menu">
                 <a href="#segurancaLocal" data-toggle="collapse" aria-expanded="{{ Request::is('seguranca/*', 'auditorias*') ? 'true' : 'false' }}" class="dropdown-toggle">
                     <div class="">
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-lock">
                             <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                             <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                         </svg>
                         <span>{{ __('Segurança') }}</span>
                     </div>
                     <div>
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-chevron-right">
                             <polyline points="9 18 15 12 9 6"></polyline>
                         </svg>
                     </div>
                 </a>
                 <ul class="collapse submenu list-unstyled {{ Request::is('seguranca/*', 'auditorias*') ? 'collapse show' : '' }}" id="segurancaLocal" data-parent="#accordionExample">
                     @if (auth()->check() && auth()->user()->hasPerfilRegra('menu-usuarios-instituicao'))
                         @php
                             // Obtém o perfil_id da sessão
                             $perfilID = session('session_perfil')->perfil_id;

                             // Recupera o nível do perfil baseado no perfil_id
                             $perfilUsuario = \App\Models\Perfil::where('id', $perfilID)->first();

                             // Verifica o nível do perfil
                             $hrefRoute =
                                 $perfilUsuario && $perfilUsuario->nivel === 'S'
                                     ? route('admin.index')
                                     : route('usuarios.index');
                         @endphp

                         <li  {!! Request::is('seguranca/users', 'seguranca/users/*') ? 'class="active"' : '' !!}>
                             <a href="{{ $hrefRoute }}"> {{ __('Gerenciar usuários') }}</a>
                         </li>

                         @if (auth()->check() && auth()->user()->hasPerfilRegra('auditoria'))
                             <li {!! Request::is('auditorias*') ? 'class="active"' : '' !!}>
                                 <a href="{{ route('auditorias.index') }}"> {{ __('Auditorias') }}</a>
                             </li>
                         @endif
                     @endif
                 </ul>
             </li>

             <li class="menu">
                 <a href="#perfil" data-toggle="collapse" aria-expanded="{{Request::is('usuario/*') ? 'true' : 'false' }}" class="dropdown-toggle">
                     <div class="">
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-user">
                             <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                             <circle cx="12" cy="7" r="4"></circle>
                         </svg>
                         <span>{{ __('Perfil') }}</span>
                     </div>
                     <div>
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-chevron-right">
                             <polyline points="9 18 15 12 9 6"></polyline>
                         </svg>
                     </div>
                 </a>
                 <ul class="collapse submenu list-unstyled {{ Request::is('usuario/*') ? 'collapse show' : '' }}" id="perfil" data-parent="#accordionExample">
                     <li {!! Request::is('usuario/perfis') ? 'class="active"' : '' !!}>
                         <a href="{{ route('perfil.index') }}"> {{ __('Dados Pessoais') }}</a>
                     </li>
                     <li {!! Request::is('usuario/perfil/carteira-digital') ? 'class="active"' : '' !!}>
                         <a href="{{ route('perfil.carteira-digital') }}"> Carteira Digital</a>
                     </li>
                     @if (auth()->user()->pessoa_id)
                         <li {!! Request::is('usuario/clerigos/perfil/dependentes') ? 'class="active"' : '' !!}>
                             <a href="{{ route('clerigos.perfil.dependentes.index') }}"> {{ __('Dependentes') }}</a>
                         </li>
                         <li {!! Request::is('usuario/clerigos/perfil/prebendas') ? 'class="active"' : '' !!}>
                             <a href="{{ route('clerigos.perfil.prebendas.index') }}"> {{ __('Prebendas') }}</a>
                         </li>
                         <li  {!! Request::is('usuario/clerigos/perfil/imposto-de-renda') ? 'class="active"' : '' !!}>
                             <a href="{{ route('clerigos.perfil.impostoDeRenda.index') }}"> {{ __('Imposto de Renda') }}</a>
                         </li>
                         @if (App\Services\InformeRendimentos\ChecaArquivoExistenteService::execute(date('Y')))
                             <li>
                                 <a href="{{ route('informe_rendimentos.exibirPdf', ['ano' => date('Y')]) }}"
                                     target="_blank">{{ __('Informe de Rendimentos') }}</a>
                             </li>
                         @endif
                     @endif
                 </ul>
             </li>

