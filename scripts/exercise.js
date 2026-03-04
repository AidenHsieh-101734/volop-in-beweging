(function() {
  window.toggleExercise = async function(checkbox, itemId) {
    const item = checkbox.closest('.exercise-item');
    const isChecked = checkbox.checked;
    const endpoint = isChecked ? 'exercise.php?complete=1' : 'exercise.php?uncomplete=1';
    
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `item_id=${itemId}`
      });
      
      if (response.ok) {
        if (isChecked) {
          item.classList.add('completed', 'just-completed');
          setTimeout(() => item.classList.remove('just-completed'), 400);
        } else {
          item.classList.remove('completed');
        }

        updateProgressBar();

        if (window.anime && isChecked) {
          anime({
            targets: item,
            scale: [1, 1.05, 1],
            duration: 400,
            easing: 'easeOutElastic(1, .8)'
          });
        }
      }
    } catch (error) {
      console.error('Error toggling exercise:', error);
      checkbox.checked = !isChecked;
    }
  };

  function updateProgressBar() {
    const items = document.querySelectorAll('.exercise-item');
    const completed = document.querySelectorAll('.exercise-item.completed');
    const progressFill = document.querySelector('.progress-fill');
    const progressSection = document.querySelector('.progress-section');
    
    if (progressFill && progressSection && items.length > 0) {
      const percentage = Math.round((completed.length / items.length) * 100);
      progressFill.style.width = percentage + '%';

      const progressTextSpan = progressSection.querySelector('.small:last-child');
      if (progressTextSpan) {
        progressTextSpan.textContent = `${completed.length} / ${items.length} oefeningen (${percentage}%)`;
      }
    }
  }

  window.addExercise = function() {
    const list = document.getElementById('exerciseList');
    const count = list.children.length;
    
    const row = document.createElement('div');
    row.className = 'exercise-input-row';
    row.innerHTML = `
      <select name="exercises[${count}][day]" class="day-select">
        <option value="1">Dag 1</option>
        <option value="2">Dag 2</option>
        <option value="3">Dag 3</option>
        <option value="4">Dag 4</option>
        <option value="5">Dag 5</option>
        <option value="6">Dag 6</option>
        <option value="7">Dag 7</option>
      </select>
      <input type="text" name="exercises[${count}][description]" placeholder="Oefening beschrijving" required>
      <button type="button" class="btn-remove" onclick="removeExercise(this)">×</button>
    `;
    
    list.appendChild(row);

    if (window.anime) {
      anime({
        targets: row,
        translateY: [-20, 0],
        opacity: [0, 1],
        duration: 300,
        easing: 'easeOutQuad'
      });
    }
  };

  window.removeExercise = function(button) {
    const row = button.closest('.exercise-input-row');
    const list = document.getElementById('exerciseList');

    if (list.children.length <= 1) {
      alert('Je moet minimaal 1 oefening hebben.');
      return;
    }

    if (window.anime) {
      anime({
        targets: row,
        translateX: [0, 50],
        opacity: [1, 0],
        duration: 300,
        easing: 'easeInQuad',
        complete: () => row.remove()
      });
    } else {
      row.remove();
    }
  };

  window.addExerciseEdit = function() {
    const list = document.getElementById('exerciseListEdit');
    const count = list.children.length;
    const row = document.createElement('div');
    row.className = 'exercise-input-row';
    row.innerHTML = `
      <select name="exercises[${count}][day]" class="day-select">
        <option value="1">Dag 1</option>
        <option value="2">Dag 2</option>
        <option value="3">Dag 3</option>
        <option value="4">Dag 4</option>
        <option value="5">Dag 5</option>
        <option value="6">Dag 6</option>
        <option value="7">Dag 7</option>
      </select>
      <input type="text" name="exercises[${count}][description]" placeholder="Oefening beschrijving" required>
      <button type="button" class="btn-remove" onclick="removeExerciseEdit(this)">×</button>
    `;
    list.appendChild(row);
    if (window.anime) {
      anime({ targets: row, translateY: [-20, 0], opacity: [0, 1], duration: 300, easing: 'easeOutQuad' });
    }
  };

  window.removeExerciseEdit = function(button) {
    const row = button.closest('.exercise-input-row');
    const list = document.getElementById('exerciseListEdit');
    if (list.children.length <= 1) { return; }
    if (window.anime) {
      anime({ targets: row, translateX: [0, 50], opacity: [1, 0], duration: 300, easing: 'easeInQuad', complete: () => row.remove() });
    } else {
      row.remove();
    }
  };

  window.archivePlan = async function(planId) {
    if (!confirm('Weet je zeker dat je dit schema wilt archiveren?')) {
      return;
    }
    
    try {
      const response = await fetch('exercise.php?archive=1', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `plan_id=${planId}`
      });
      
      if (response.ok) {
        const card = document.querySelector(`[data-plan-id="${planId}"]`);
        if (card && window.anime) {
          anime({
            targets: card,
            opacity: [1, 0],
            translateY: [0, -20],
            duration: 400,
            easing: 'easeInQuad',
            complete: () => {
              card.remove();
              const grid = document.querySelector('.plans-grid');
              if (grid && grid.children.length === 0) {
                location.reload();
              }
            }
          });
        } else {
          location.reload();
        }
      }
    } catch (error) {
      console.error('Error archiving plan:', error);
      alert('Er is een fout opgetreden bij het archiveren.');
    }
  };

  window.deletePlan = async function(planId) {
    if (!confirm('Weet je zeker dat je dit schema wilt verwijderen? Dit kan niet ongedaan worden gemaakt.')) {
      return;
    }
    
    try {
      const response = await fetch('exercise.php?delete=1', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `plan_id=${planId}`
      });
      
      if (response.ok) {
        const card = document.querySelector(`[data-plan-id="${planId}"]`);
        if (card && window.anime) {
          anime({
            targets: card,
            scale: [1, 0.8],
            opacity: [1, 0],
            duration: 400,
            easing: 'easeInQuad',
            complete: () => {
              card.remove();
              const grid = document.querySelector('.plans-grid');
              if (grid && grid.children.length === 0) {
                location.reload();
              }
            }
          });
        } else {
          location.reload();
        }
      }
    } catch (error) {
      console.error('Error deleting plan:', error);
      alert('Er is een fout opgetreden bij het verwijderen.');
    }
  };
})();
