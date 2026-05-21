document.addEventListener("DOMContentLoaded", function () {
    console.log("Shop project ready");
});

function showSuccess(message) {
    Swal.fire({
        icon: 'success',
        title: 'Thành công',
        text: message,
        confirmButtonText: 'OK',
        customClass: {
            confirmButton: 'btn btn-dark px-4'
        },
        buttonsStyling: false
    });
}

function showError(message) {
    Swal.fire({
        icon: 'error',
        title: 'Có lỗi xảy ra',
        text: message,
        confirmButtonText: 'Đóng',
        customClass: {
            confirmButton: 'btn btn-dark px-4'
        },
        buttonsStyling: false
    });
}

function showWarning(message) {
    Swal.fire({
        icon: 'warning',
        title: 'Thông báo',
        text: message,
        confirmButtonText: 'Đóng',
        customClass: {
            confirmButton: 'btn btn-dark px-4'
        },
        buttonsStyling: false
    });
}

function showToast(message, icon = 'success') {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: message,
        showConfirmButton: false,
        timer: 2200,
        timerProgressBar: true
    });
}

async function confirmAction(message, confirmText = 'Xác nhận') {
    const result = await Swal.fire({
        icon: 'warning',
        title: 'Bạn chắc chứ?',
        text: message,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Hủy',
        reverseButtons: true,
        customClass: {
            confirmButton: 'btn btn-danger ms-2',
            cancelButton: 'btn btn-outline-secondary'
        },
        buttonsStyling: false
    });

    return result.isConfirmed;
}

document.addEventListener('click', async function (e) {
    const link = e.target.closest('.btn-confirm-link');
    if (!link) return;

    e.preventDefault();

    const message = link.dataset.message || 'Bạn có chắc muốn thực hiện thao tác này?';
    const confirmText = link.dataset.confirmText || 'Xác nhận';

    const ok = await confirmAction(message, confirmText);
    if (ok) {
        window.location.href = link.href;
    }
});