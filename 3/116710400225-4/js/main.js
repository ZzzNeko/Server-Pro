import { clothingTypes, categoryLabel as clothingLabel } from "./data/clothing.js";
import { electronicsTypes, categoryLabel as electronicsLabel } from "./data/electronics.js";

const catalog = {
  clothing: { label: clothingLabel, types: clothingTypes },
  electronics: { label: electronicsLabel, types: electronicsTypes },
};

const categoryMenuEl = document.getElementById("category-menu");
const typeMenuEl = document.getElementById("type-menu");
const productListEl = document.getElementById("product-list");
const productDetailEl = document.getElementById("product-detail");

function renderCategoryMenu() {
  let html = "";
  for (const key in catalog) {
    html += `<button data-category="${key}">${catalog[key].label}</button>`;
  }
  categoryMenuEl.innerHTML = html;
}

function renderTypeMenu(categoryKey) {
  const types = catalog[categoryKey].types;
  let html = "";
  for (const typeKey in types) {
    html += `<button data-category="${categoryKey}" data-type="${typeKey}">${types[typeKey].label}</button>`;
  }
  typeMenuEl.innerHTML = html;
  productListEl.innerHTML = "";
  productDetailEl.innerHTML = "";
}

function renderProductList(categoryKey, typeKey) {
  const items = catalog[categoryKey].types[typeKey].items;
  let html = "<ul>";
  for (const product of items) {
    html += product.renderListItem();
  }
  html += "</ul>";
  productListEl.innerHTML = html;
  productDetailEl.innerHTML = "";

  const listItems = productListEl.querySelectorAll(".product-item");
  listItems.forEach((li) => {
    li.addEventListener("click", () => {
      const product = items.find((p) => p.code === li.dataset.code);
      productDetailEl.innerHTML = product.renderDetail();
    });
  });
}

categoryMenuEl.addEventListener("click", (e) => {
  if (e.target.tagName !== "BUTTON") return;
  renderTypeMenu(e.target.dataset.category);
});

typeMenuEl.addEventListener("click", (e) => {
  if (e.target.tagName !== "BUTTON") return;
  renderProductList(e.target.dataset.category, e.target.dataset.type);
});

renderCategoryMenu();