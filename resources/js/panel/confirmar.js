// Pide confirmar antes de enviar: data-confirmar="¿…?" en el <form> o en uno de sus botones.
// En la fase de captura y cortando el evento: si la persona cancela, nadie más se entera del envío.
document.addEventListener('submit', (e) => {
    const pregunta = e.submitter?.dataset.confirmar ?? e.target.dataset.confirmar;

    if (pregunta && !window.confirm(pregunta)) {
        e.preventDefault();
        e.stopImmediatePropagation();
    }
}, true);
