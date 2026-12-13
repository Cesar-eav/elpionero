// Mantiene viva la sesión mientras alguien escribe un texto largo, para no perderlo con un error 419.
// Si igual se cerró (el computador durmió, por ejemplo), avisa. Al entrar de nuevo en otra pestaña el
// token cambia: se actualiza en los formularios de esta y se puede guardar.
const CADA = 10 * 60 * 1000;

export function iniciarPulso() {
    const aviso = document.querySelector('[data-sesion]');

    async function pulso() {
        let respuesta;
        try {
            respuesta = await fetch(aviso.dataset.sesion, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        } catch {
            return; // sin conexión: se intenta en el próximo
        }

        if (respuesta.ok) {
            const { token } = await respuesta.json();
            document.querySelectorAll('input[name=_token]').forEach((campo) => { campo.value = token; });
            aviso.hidden = true;
        } else if (respuesta.status === 401) {
            aviso.hidden = false;
        }
    }

    setInterval(pulso, CADA);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) pulso(); });
}
