import { CATEGORIES, PRODUCTS, productsByCat, NO_PHOTO } from "../data.js";
import { mountLayout, observeReveals } from "../layout.js";
import { productGrid, categoryUrl, icons } from "../render.js";
import { plural } from "../format.js";

mountLayout();

const catArt = {
  watches: "kairon-chrono",
  sneakers: "runa-air",
  headphones: "sonora-x2",
  backpacks: "kairon-city-20",
};

const homeCats = CATEGORIES.filter((c) => c.showOnHome);
document.getElementById("home-categories").innerHTML = homeCats
  .map((c) => {
    const n = productsByCat(c.id).length;
    return `<a class="cat-tile reveal" href="${categoryUrl(c.id)}">
    <img src="${c.image || NO_PHOTO}" alt="" width="800" height="600" loading="lazy">
    <span class="cat-tile__body"><strong>${c.name}</strong><small>${n} ${plural(n, ["товар", "товара", "товаров"])} · ${c.blurb}</small></span>
    <span class="cat-tile__arrow">${icons.arrow}</span>
  </a>`;
  })
  .join("");

console.log("PRODUCTS >>> ", PRODUCTS);

const hits = PRODUCTS.filter((p) => p.badge === "hit")
  .concat(PRODUCTS.filter((p) => p.badge !== "hit" && p.rating >= 4.7))
  .slice(0, 8);
document.getElementById("home-hits").innerHTML = productGrid(hits);

const fresh = PRODUCTS.filter((p) => p.badge === "new").slice(0, 4);
document.getElementById("home-new").innerHTML = productGrid(fresh);

const benefits = [
  [
    icons.truck,
    "Бесплатная доставка",
    "При заказе от 300 BYN по всей Беларуси",
  ],
  [
    icons.shield,
    "Гарантия до 12 месяцев",
    "Официальная гарантия на всю технику",
  ],
  [icons.refresh, "14 дней на возврат", "Вернём деньги, если товар не подошёл"],
  [icons.wallet, "Оплата при получении", "Картой или наличными курьеру"],
];
document.getElementById("home-benefits").innerHTML = benefits
  .map(
    ([i, t, d]) =>
      `<div class="benefit reveal"><span class="benefit__icon">${i}</span><div><strong>${t}</strong><p>${d}</p></div></div>`,
  )
  .join("");

observeReveals();
