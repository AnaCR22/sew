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

        form.querySelectorAll("[data-correcta]").forEach(campo => {
            let respuesta = "";

            if (campo.tagName === "FIELDSET") {
                const marcado = campo.querySelector("input:checked");
                if (marcado) respuesta = marcado.value;
            } else {
                respuesta = campo.value;
            }

            if (respuesta === campo.dataset.correcta) this.puntuacion++;
        });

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