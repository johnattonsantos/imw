(function () {
    const form = document.getElementById('formDiario');
    const field = document.getElementById('conteudo');
    if (!form || !field || !window.tinymce) return;

    const feedback = document.createElement('div');
    feedback.id = 'conteudo-erro';
    feedback.className = 'text-danger mt-2';
    feedback.setAttribute('role', 'alert');
    feedback.hidden = true;
    feedback.textContent = 'Informe o conteúdo da aula.';
    field.parentElement.appendChild(feedback);
    field.setAttribute('aria-describedby', feedback.id);

    function hasContent(editor) {
        return editor.getContent({ format: 'text' }).replace(/\u00a0/g, ' ').trim().length > 0;
    }

    form.addEventListener('submit', function (event) {
        const editor = window.tinymce.get(field.id);
        if (!editor || !editor.initialized) return;

        window.tinymce.triggerSave();
        if (!hasContent(editor)) {
            event.preventDefault();
            feedback.hidden = false;
            editor.focus();
        }
    });

    window.tinymce.init({
        selector: '#conteudo',
        height: 320,
        menubar: true,
        language: 'pt_BR',
        theme: 'modern',
        plugins: [
            'advlist autolink lists link charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime table contextmenu paste code'
        ],
        toolbar: 'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link | code',
        relative_urls: false,
        remove_script_host: false,
        setup: function (editor) {
            editor.on('init', function () {
                // O textarea fica oculto: a validacao passa a focar o editor visivel.
                field.required = false;
                editor.save();
            });
            editor.on('change input undo redo SetContent', function () {
                editor.save();
                if (hasContent(editor)) feedback.hidden = true;
            });
        }
    });
})();
