function toggleCoachKey() {
    const coachRadio = document.querySelector('input[name="role"][value="coach"]');
    const keyField = document.getElementById('coachKeyField');
    const keyInput = document.getElementById('privateKeyInput');

    if (coachRadio.checked) {
        keyField.style.display = 'block';
        keyInput.required = true;
    } else {
        keyField.style.display = 'none';
        keyInput.required = false;
        keyInput.value = '';
    }
}
