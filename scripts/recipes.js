document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('recipe-modal');
    const closeModal = document.querySelector('.close-modal');
    const viewButtons = document.querySelectorAll('.btn-view-recipe');

    if (modal) {
        viewButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = btn.dataset.title;
                document.getElementById('modal-category').textContent = btn.dataset.category;
                document.getElementById('modal-category').className = `category-badge ${btn.dataset.category.toLowerCase()}`;

                document.getElementById('modal-calories').textContent = btn.dataset.calories ? `${btn.dataset.calories} kcal` : '';
                document.getElementById('modal-time').textContent = btn.dataset.time ? `${btn.dataset.time} min` : '';
                document.getElementById('modal-servings').textContent = btn.dataset.servings ? `${btn.dataset.servings} pers.` : '';

                document.getElementById('modal-difficulty').textContent = btn.dataset.difficulty;
                document.getElementById('modal-difficulty').className = `difficulty-badge ${btn.dataset.difficulty.toLowerCase()}`;

                document.getElementById('modal-description').textContent = btn.dataset.description;

                const ingredientsList = document.getElementById('modal-ingredients');
                ingredientsList.innerHTML = '';
                if (btn.dataset.ingredients) {
                    const ingredients = btn.dataset.ingredients.split('\n');
                    ingredients.forEach(ing => {
                        if (ing.trim()) {
                            const div = document.createElement('div');
                            div.className = 'ingredient-item';
                            div.textContent = `✓ ${ing}`;
                            ingredientsList.appendChild(div);
                        }
                    });
                }

                const instructionsList = document.getElementById('modal-instructions');
                instructionsList.innerHTML = '';
                if (btn.dataset.instructions) {
                    const instructions = btn.dataset.instructions.split('\n');
                    instructions.forEach(inst => {
                        if (inst.trim()) {
                            const div = document.createElement('div');
                            div.className = 'instruction-item';
                            div.textContent = inst;
                            instructionsList.appendChild(div);
                        }
                    });
                }

                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            });
        });

        closeModal.addEventListener('click', () => {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        });

        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    }

    const likeButtons = document.querySelectorAll('.btn-like');
    likeButtons.forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.stopPropagation();
            const id = btn.dataset.id;
            const countSpan = btn.querySelector('.like-count');
            const iconSpan = btn.querySelector('.heart-icon');

            try {
                const formData = new FormData();
                formData.append('action', 'like');
                formData.append('id', id);

                const response = await fetch('recipes.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                if (data.success) {
                    countSpan.textContent = data.likes;
                    if (data.liked) {
                        btn.classList.add('liked');
                        iconSpan.textContent = '♥';
                    } else {
                        btn.classList.remove('liked');
                        iconSpan.textContent = '♡';
                    }
                }
            } catch (error) {
                console.error('Error liking recipe:', error);
            }
        });
    });
});
