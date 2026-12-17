<li {!! Request::routeIs('regiao.relatorio.membrosministerio*') ? 'class="active"' : '' !!}>
    <a href="{{ route('regiao.relatorio.membrosministerio') }}">{{ __('Membros por Ministério') }}</a>
</li>
<x-regional-report-group id="relatorios-srec-ebd" title="EBD">
    @foreach(\App\Support\AcessoSrec::EBD_MENUS as $rota => $titulo)
        <li {!! Request::routeIs($rota) ? 'class="active"' : '' !!}>
            <a href="{{ route($rota) }}">{{ __($titulo) }}</a>
        </li>
    @endforeach
</x-regional-report-group>
<x-regional-report-group id="relatorios-srec-gceu" title="GCEU">
    @foreach(\App\Support\AcessoSrec::GCEU_MENUS as $rota => $titulo)
        <li {!! Request::routeIs($rota) ? 'class="active"' : '' !!}>
            <a href="{{ route($rota) }}">{{ __($titulo) }}</a>
        </li>
    @endforeach
</x-regional-report-group>
