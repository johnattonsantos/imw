(function (window, $) {
    'use strict';
    if (!$) return;
    $(function () {
        if (!$.fn.datepicker) return;
        $('.investimento-mes-ano').datepicker({
            dateFormat: 'mm/yy',
            changeMonth: true,
            changeYear: true,
            showButtonPanel: true,
            closeText: 'Aplicar',
            currentText: 'Hoje',
            monthNamesShort: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            yearRange: '1900:2100',
            beforeShow: function (input, inst) {
                inst.dpDiv.addClass('investimento-mes-picker');
                inst.investimentoMesAlterado = false;
                try {
                    // jQuery UI 1.12 precisa de um dia para interpretar mes/ano.
                    return { defaultDate: $.datepicker.parseDate('dd/mm/yy', '01/' + input.value.trim()) };
                } catch (error) {
                    return { defaultDate: null };
                }
            },
            onChangeMonthYear: function (year, month, inst) {
                inst.investimentoMesAlterado = true;
            },
            onClose: function (dateText, inst) {
                const month = inst.dpDiv.find('.ui-datepicker-month').val();
                const year = inst.dpDiv.find('.ui-datepicker-year').val();
                let data = null;
                if (!inst.investimentoMesAlterado && dateText.trim()) {
                    try {
                        data = $.datepicker.parseDate('dd/mm/yy', '01/' + dateText.trim());
                    } catch (error) {
                        // Mantem o texto invalido para a validacao do formulario.
                    }
                } else if (month !== undefined && year !== undefined) {
                    data = new Date(Number(year), Number(month), 1);
                }
                if (data) {
                    $(this).datepicker('setDate', data);
                    $(this).trigger('change');
                }
                inst.dpDiv.removeClass('investimento-mes-picker');
            }
        });
    });
})(window, window.jQuery);
