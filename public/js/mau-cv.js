function useTemplate(templateName) {
    // Chọn mẫu CV xong phải chuyển đến biểu mẫu điền thông tin, không chuyển sang trang AI chat.
    window.location.href = "create-cv-form.php?template=" + encodeURIComponent(templateName);
}

const filterButtons = document.querySelectorAll(".filter-btn");
const templateCards = document.querySelectorAll(".cv-card[data-categories]");

filterButtons.forEach(button => {
    button.addEventListener("click", function () {
        const category = this.dataset.filter;

        filterButtons.forEach(filterButton => {
            const isActive = filterButton === this;
            filterButton.classList.toggle("active", isActive);
            filterButton.setAttribute("aria-pressed", String(isActive));
        });

        templateCards.forEach(card => {
            const categories = card.dataset.categories.split(/\s+/);
            card.style.display = category === "all" || categories.includes(category) ? "" : "none";
        });
    });
});
