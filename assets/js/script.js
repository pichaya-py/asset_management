/* ===============================
   Toast Notification
================================= */
function showToast(message, type = "info") {
    let container = document.querySelector(".toast-container");
    if (!container) {
        container = document.createElement("div");
        container.className = "toast-container";
        document.body.appendChild(container);
    }

    const toast = document.createElement("div");
    toast.className = `toast toast-${type}`;
    toast.innerText = message;

    container.appendChild(toast);

    setTimeout(() => { toast.classList.add("show"); }, 100);

    // หายไปอัตโนมัติ 3 วินาที
    setTimeout(() => {
        toast.classList.remove("show");
        setTimeout(() => toast.remove(), 400);
    }, 3000);
}

/* ===============================
   Loader
================================= */
function showLoader() {
    const loader = document.getElementById("loader");
    if (loader) loader.style.display = "flex";
}

function hideLoader() {
    const loader = document.getElementById("loader");
    if (loader) loader.style.display = "none";
}

/* ===============================
   Modal Popup
================================= */
let modalCallback = null;

function showModal(title, message, callback) {
    const modal = document.getElementById("modal");
    if (!modal) return;

    document.getElementById("modal-title").innerText = title;
    document.getElementById("modal-message").innerText = message;
    modal.style.display = "flex";

    modalCallback = callback;

    document.getElementById("modal-confirm").onclick = () => {
        if (modalCallback) modalCallback();
        closeModal();
    };
}

function closeModal() {
    const modal = document.getElementById("modal");
    if (modal) modal.style.display = "none";
    modalCallback = null;
}
