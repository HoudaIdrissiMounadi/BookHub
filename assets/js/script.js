document.addEventListener('DOMContentLoaded', function() {
    // Validation du formulaire de livre (ajout/modification)
    const bookForm = document.getElementById('bookForm');
    if (bookForm) {
        bookForm.addEventListener('submit', function(e) {
            const titre = document.getElementById('titre').value.trim();
            const auteur = document.getElementById('auteur').value.trim();
            const annee = document.getElementById('annee').value.trim();
            const categorie = document.getElementById('categorie').value.trim();

            let errors = [];

            if (titre === '') errors.push("Le titre est requis.");
            if (auteur === '') errors.push("L'auteur est requis.");
            if (annee === '' || isNaN(annee)) errors.push("L'année doit être un nombre.");
            if (categorie === '') errors.push("La catégorie est requise.");

            if (errors.length > 0) {
                e.preventDefault();
                alert(errors.join("\n"));
            }
        });
    }

    // Confirmation de suppression (déjà géré par onclick inline, mais on peut renforcer ici)
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        if (!button.onclick) { // Si pas déjà de onclick
            button.addEventListener('click', function(e) {
                if (!confirm("Êtes-vous sûr de vouloir supprimer ce livre ?")) {
                    e.preventDefault();
                }
            });
        }
    });

    // Auto-soumission du filtre lors du changement de catégorie ou de tri
    const filterSelects = document.querySelectorAll('.search-form select, .filter-form select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            this.form.submit();
        });
    });
});
