document.addEventListener('DOMContentLoaded', function () {
    const returnButtons = document.querySelectorAll('.close-dialog, .cancel-dialog');
    returnButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            window.location.href = 'index.php';
        });
    });
});
