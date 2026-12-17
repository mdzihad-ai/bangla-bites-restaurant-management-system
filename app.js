
document.addEventListener('DOMContentLoaded', () => {

    // Confirmation
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {

            if (!confirm(el.getAttribute('data-confirm') || 'Are you sure?')) {
                e.preventDefault();
            }

        });
    });


// 
    const search = document.querySelector('#menuSearch');

    if (search) {
        search.addEventListener('input', () => {

            const q = search.value.toLowerCase();

            document.querySelectorAll('[data-food-card]').forEach(card => {

                card.hidden = !card.dataset.foodName.toLowerCase().includes(q);

            });

        });
    }

});