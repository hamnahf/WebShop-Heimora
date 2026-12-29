"use strict";

const TAX_RATE = 0.19;

/* ---------- Part 1: price with 19% tax ---------- */

/**
 * Calculates the price including 19% tax.
 * @param {number} priceWOTax price without tax
 * @returns {number} price with tax, rounded to 2 decimals
 */
function getTotalPrice(priceWOTax) {
  return Math.round(priceWOTax * (1 + TAX_RATE) * 100) / 100;
}

function formatEuro(value) {
  return value.toLocaleString("de-DE", { style: "currency", currency: "EUR" });
}

function showPrices() {
  const input = document.getElementById("priceWOTax");
  const output = document.getElementById("priceResult");
  const price = parseFloat(input.value.replace(",", "."));

  if (isNaN(price) || price < 0) {
    output.textContent = "Please enter a valid price (0 or higher).";
    output.className = "result error";
    return;
  }
  const total = getTotalPrice(price);
  const tax = Math.round((total - price) * 100) / 100;
  output.innerHTML =
    "Without tax: <strong>" + formatEuro(price) + "</strong><br>" +
    "Tax (19%): <strong>" + formatEuro(tax) + "</strong><br>" +
    "With tax: <strong>" + formatEuro(total) + "</strong>";
  output.className = "result ok";
}

/* ---------- Part 2, function 1: order summary ---------- */

/**
 * Calculates an order summary: quantity discount, coupon,
 * shipping costs and the final price with tax.
 * Rules:
 *  - 10 or more items: 10% discount, 5 or more: 5% discount
 *  - coupon "WEB10" gives another 10% off, "FREESHIP" removes shipping
 *  - shipping is 4.90 EUR, free from 50 EUR net value
 */
function calculateOrderSummary(unitPriceWOTax, quantity, couponCode) {
  const summary = { valid: true, message: "" };

  if (isNaN(unitPriceWOTax) || unitPriceWOTax < 0 || !Number.isInteger(quantity) || quantity < 1) {
    summary.valid = false;
    summary.message = "Enter a valid unit price and a quantity of at least 1.";
    return summary;
  }

  let net = unitPriceWOTax * quantity;
  let discountRate = 0;
  if (quantity >= 10) {
    discountRate = 0.10;
  } else if (quantity >= 5) {
    discountRate = 0.05;
  }

  const code = (couponCode || "").trim().toUpperCase();
  if (code === "WEB10") {
    discountRate += 0.10;
  }

  const discount = net * discountRate;
  net = net - discount;

  let shipping = net >= 50 ? 0 : 4.90;
  if (code === "FREESHIP") {
    shipping = 0;
  }

  const netWithShipping = net + shipping;
  summary.discount = discount;
  summary.shipping = shipping;
  summary.net = netWithShipping;
  summary.gross = getTotalPrice(netWithShipping);
  summary.couponKnown = code === "" || code === "WEB10" || code === "FREESHIP";
  return summary;
}

function showOrderSummary() {
  const price = parseFloat(document.getElementById("unitPrice").value.replace(",", "."));
  const qty = parseInt(document.getElementById("quantity").value, 10);
  const coupon = document.getElementById("coupon").value;
  const output = document.getElementById("orderResult");
  const s = calculateOrderSummary(price, qty, coupon);

  if (!s.valid) {
    output.textContent = s.message;
    output.className = "result error";
    return;
  }
  output.innerHTML =
    "Discount: <strong>-" + formatEuro(s.discount) + "</strong><br>" +
    "Shipping: <strong>" + formatEuro(s.shipping) + "</strong><br>" +
    "Net total: <strong>" + formatEuro(s.net) + "</strong><br>" +
    "Total incl. 19% tax: <strong>" + formatEuro(s.gross) + "</strong>" +
    (s.couponKnown ? "" : "<br><em>Unknown coupon code, ignored.</em>");
  output.className = "result ok";
}

/* ---------- Part 2, function 2: filter and sort products ---------- */

const products = [
  { name: "Red Backpack", price: 39.90 },
  { name: "Blue Water Bottle", price: 12.50 },
  { name: "Green Notebook", price: 6.99 },
  { name: "Black Headphones", price: 89.00 },
  { name: "Blue Desk Lamp", price: 24.95 },
  { name: "Red Mug", price: 9.90 }
];

/**
 * Filters the product list by a search text and a maximum price
 * and sorts it by the chosen key.
 * sortKey: "name-asc", "price-asc" or "price-desc"
 */
function filterAndSortProducts(list, searchText, maxPrice, sortKey) {
  const query = searchText.trim().toLowerCase();
  let result = list.filter(function (p) {
    const matchesName = query === "" || p.name.toLowerCase().includes(query);
    const matchesPrice = isNaN(maxPrice) || p.price <= maxPrice;
    return matchesName && matchesPrice;
  });

  result = result.slice(); // keep the original array untouched
  if (sortKey === "price-asc") {
    result.sort(function (a, b) { return a.price - b.price; });
  } else if (sortKey === "price-desc") {
    result.sort(function (a, b) { return b.price - a.price; });
  } else {
    result.sort(function (a, b) { return a.name.localeCompare(b.name); });
  }
  return result;
}

function renderProducts() {
  const text = document.getElementById("search").value;
  const maxPrice = parseFloat(document.getElementById("maxPrice").value.replace(",", "."));
  const sortKey = document.getElementById("sortKey").value;
  const body = document.getElementById("productBody");
  const rows = filterAndSortProducts(products, text, maxPrice, sortKey);

  body.innerHTML = "";
  if (rows.length === 0) {
    body.innerHTML = '<tr><td colspan="3">No products found.</td></tr>';
    return;
  }
  rows.forEach(function (p) {
    const tr = document.createElement("tr");
    tr.innerHTML = "<td>" + p.name + "</td><td>" + formatEuro(p.price) +
      "</td><td>" + formatEuro(getTotalPrice(p.price)) + "</td>";
    body.appendChild(tr);
  });
}

/* ---------- Event wiring ---------- */

document.addEventListener("DOMContentLoaded", function () {
  document.getElementById("priceBtn").addEventListener("click", showPrices);
  document.getElementById("orderBtn").addEventListener("click", showOrderSummary);
  ["search", "maxPrice", "sortKey"].forEach(function (id) {
    document.getElementById(id).addEventListener("input", renderProducts);
  });
  renderProducts();
});
