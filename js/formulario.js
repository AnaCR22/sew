class Formulario {

    constructor() {
        this.puntuacion = 0;
        this.dureza = "";
        this.descripcion = "";
        this.usuario = "";

        const boton = document.querySelector('form button[type="submit"]');
        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {
        event.preventDefault();

        const form = event.target.closest("form");
        this.puntuacion = 0;

        const numero   = form.querySelector('input[name="numero-etapa"]');
        const fecha    = form.querySelector('input[name="fecha"]');
        const salida   = form.querySelector('select[name="salida"]');
        const llegada  = form.querySelector('select[name="llegada"]');
        const longitud = form.querySelector('input[name="longitud"]');
        const desnivel = form.querySelector('input[name="desnivel"]');

        if (numero.value === numero.dataset.correcta) this.puntuacion++;
        if (fecha.value === fecha.dataset.correcta) this.puntuacion++;
        if (salida.value === salida.dataset.correcta) this.puntuacion++;
        if (llegada.value === llegada.dataset.correcta) this.puntuacion++;
        if (longitud.value === longitud.dataset.correcta) this.puntuacion++;
        if (desnivel.value === desnivel.dataset.correcta) this.puntuacion++;

        const tipo = form.querySelector('input[name="tipo-etapa"]:checked');
        const hito = form.querySelector('input[name="hito"]:checked');

        if (tipo && tipo.value === tipo.closest("fieldset").dataset.correcta) this.puntuacion++;
        if (hito && hito.value === hito.closest("fieldset").dataset.correcta) this.puntuacion++;

        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="usuario"]').value;

        this.calificar();
    }

    calificar() {
        const form = document.querySelector("form");

        const anterior = form.nextElementSibling;
        if (anterior && anterior.tagName === "P") anterior.remove();

        const p = document.createElement("p");
        p.textContent = this.usuario + " has obtenido " + this.puntuacion +
            " puntos, la dureza que has asignado a la etapa es " + this.dureza +
            " y tu descripción " + this.descripcion;

        form.insertAdjacentElement("afterend", p);
    }
}

const formulario = new Formulario();