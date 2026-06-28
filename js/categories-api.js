async function loadCategories() {
    const container = document.getElementById("categories-container");

    if (!container) {
        console.error("categories-container not found");
        return;
    }

    try {
        const response = await fetch("/api/categories");
        const result = await response.json();

        console.log("API data:", result);

        if (!result.success) {
            throw new Error("API returned failure");
        }

        container.innerHTML = result.categories.map(category => `
            <div class="category-card">
                <h3>${category.name}</h3>
                <p>${category.description}</p>
            </div>
        `).join("");

    } catch (error) {
        console.error("Failed to load categories:", error);
        container.innerHTML = "<p>Unable to load categories.</p>";
    }
}

document.addEventListener("DOMContentLoaded", loadCategories);