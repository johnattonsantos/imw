                 @if (auth()->check() && (auth()->user()->hasPerfilRegra('menu-financeiro') || auth()->user()->podeVerMovimentacoesSrec()))
             <li class="menu">
                 <a href="#financeiro" data-toggle="collapse" aria-expanded="{{Request::is('financeiro/*', 'regiao/relatorio/irrf-por-igreja') ? 'true' : 'false' }}" class="dropdown-toggle">
                     <div class="">
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-dollar-sign">
                             <line x1="12" y1="1" x2="12" y2="23"></line>
                             <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                         </svg>
                         <span>{{ __('Financeiro') }}</span>
                     </div>
                     <div>
                         <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round" class="feather feather-chevron-right">
                             <polyline points="9 18 15 12 9 6"></polyline>
                         </svg>
                     </div>
                 </a>
                 <ul class="collapse submenu list-unstyled {{ Request::is('financeiro/*', 'regiao/relatorio/irrf-por-igreja') ? 'collapse show' : '' }}" id="financeiro" data-parent="#financeiro">
                     @if(auth()->user()->podeVerMovimentacoesSrec())
                         <li {!! Request::routeIs('financeiro.relatorio-movimentacoes-srec') ? 'class="active"' : '' !!}>
                             <a href="{{ route('financeiro.relatorio-movimentacoes-srec') }}">{{ __('Movimentações SREC') }}</a>
                         </li>
                     @endif
                     @unless(\App\Support\AcessoSrec::ativo())
                     <li {!! Request::is('financeiro/movimento-caixa') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-movimentocaixa-index'))
                             <a href="{{ route('financeiro.movimento.caixa') }}">{{ __('Movimento de Caixa') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/consolidar-caixa') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-consolidarcaixa'))
                             <a href="{{ route('financeiro.consolidar.caixa') }}">{{ __('Consolidação de Caixa') }}</a>
                         @endif
                     </li>
                      <li {!! Request::is('financeiro/cota-orcamentaria') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('cota-orcamentaria'))
                             <a href="{{ route('financeiro.cota.orcamentaria') }}">{{ __('Cota Orçamentária') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/plano-conta') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-planoconta'))
                             <a href="{{ route('financeiro.plano.conta') }}">{{ __('Plano Conta') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/caixas') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-caixas'))
                             <a href="{{ route('financeiro.caixas') }}">{{ __('Caixas') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/fornecedor', 'financeiro/fornecedor/*') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('fornecedores-index'))
                             <a href="{{ route('fornecedor.index') }}">{{ __('Fornecedores') }}</a>
                         @endif
                     </li>
                     <li class="submenu-fixo mt-3 mb-3">
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('menu-relatorios-financeiro'))
                             <span>{{ __('Relatórios') }}</span>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/relatorio/movimento-diario') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-relatorio-movimento-diario'))
                             <a href="{{ route('financeiro.relatorio-movimento-diario') }}">{{ __('Movimento Diário') }}</a>
                         @endif
                     </li>
                     @if (auth()->check() && auth()->user()->hasPerfilRegra('regiao-menu-relatorio') && auth()->user()->hasPerfilRegra('regiao-menu-relatorio-financeiro'))
                         <li {!! Request::is('regiao/relatorio/irrf-por-igreja') ? 'class="active"' : '' !!}>
                             <a href="{{ route('regiao.relatorio.irrf-por-igreja') }}">{{ __('IRRF por Igreja') }}</a>
                         </li>
                     @endif
                     <li {!! Request::is('financeiro/relatorio/livrocaixa') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-relatorio-livrocaixa'))
                             <a href="{{ route('financeiro.relatorio-livrocaixa') }}">{{ __('Livro Caixa') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/relatorio/balancete') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-relatorio-balancete'))
                             <a href="{{ route('financeiro.relatorio-balancete') }}">{{ __('Balancete') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/relatorio/livrograde') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-relatorio-livrograde'))
                             <a href="{{ route('financeiro.relatorio-livrograde') }}">{{ __('Livro Grade') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/relatorio/livrorazao') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-relatorio-livrorazao'))
                             <a href="{{ route('financeiro.relatorio-livrorazao') }}">{{ __('Livro Razão') }}</a>
                         @endif
                     </li>
                     <li {!! Request::is('financeiro/relatorio/movimento-bancario') ? 'class="active"' : '' !!}>
                         @if (auth()->check() && auth()->user()->hasPerfilRegra('financeiro-movimento-bancario'))
                             <a href="{{ route('financeiro.movimento-bancario') }}">{{ __('Movimento Bancário') }}</a>
                         @endif
                     </li>

                     @endunless
                 </ul>
             </li>
             @endif

