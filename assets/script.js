// Небольшие действия интерфейса. Фильтрация каталога работает и без JavaScript.
document.addEventListener('DOMContentLoaded', function () {
    // На телефоне меню скрыто, а кнопка показывает и прячет ссылки.
    const menuButton = document.querySelector('.menu-toggle');
    const menu = document.querySelector('.main-nav');
    if (menuButton && menu) {
        menuButton.addEventListener('click', function () {
            menu.classList.toggle('open');
        });
    }

    // Перед удалением запись можно отменить, чтобы избежать случайного нажатия.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const question = form.getAttribute('data-confirm') || 'Удалить запись?';
            if (!window.confirm(question)) {
                event.preventDefault();
            }
        });
    });

    // Миниатюра меняет главное изображение товара без перезагрузки страницы.
    const mainImage = document.getElementById('gallery-main');
    document.querySelectorAll('.thumb[data-image]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (mainImage) {
                mainImage.src = thumb.dataset.image;
                document.querySelectorAll('.thumb').forEach(item => item.classList.remove('active'));
                thumb.classList.add('active');
            }
        });
    });
});
