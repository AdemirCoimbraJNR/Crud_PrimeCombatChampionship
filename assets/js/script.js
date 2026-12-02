/**
 * assets/js/script.js
 * JavaScript do site PCC (puro, sem bibliotecas).
 */
document.addEventListener('DOMContentLoaded', function () {

    // 1. Confirmação antes de enviar formulários marcados com data-confirmar
    //    (usado nos botões "Excluir"). Se o usuário clicar em Cancelar,
    //    o envio é interrompido e nada é excluído.
    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (evento) {
            if (!window.confirm(form.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    // 2. Pré-visualização da foto escolhida no formulário de atleta
    var inputFoto = document.getElementById('foto');
    var previa = document.getElementById('previewFoto');
    if (inputFoto && previa) {
        inputFoto.addEventListener('change', function () {
            var arquivo = inputFoto.files[0];
            if (arquivo && arquivo.type.indexOf('image/') === 0) {
                previa.src = URL.createObjectURL(arquivo);
            }
        });
    }

    // 3. Menu em telas pequenas (botão hambúrguer)
    var botaoMenu = document.getElementById('menuToggle');
    var menu = document.getElementById('menuPrincipal');
    if (botaoMenu && menu) {
        botaoMenu.addEventListener('click', function () {
            menu.classList.toggle('aberto');
        });
    }
});
