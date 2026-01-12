/**
 * Utility functions for Estimate Form
 */
function addTableHeaders() {
  return `<th style="width: 3%"></th>
    <th style="width: 12%;">Name</th>
    <th style="width: 30%;">Description</th>
    <th style="width: 5%;">Finish</th>
    <th style="width: 7%;">Rate</th>
    <th style="width: 5%;">Discount</th>
    <th style="width: 5%;">Discounted Rate</th>
    <th style="width: 5%;">Area</th>
    <th style="width: 6%;">Actual Price</th>
    <th style="width: 6%;">Offer Price</th>
    <th style="width: 10%;">Notes</th>
    <th style="width: 7%;">Action</th>`;
}

function clearModal() {
  const setVal = (id, val) => {
    const el = document.getElementById(id);
    if (el) el.value = val;
  };
  setVal("productId", "");
  setVal("productName", "");
  setVal("productDescription", "");
  setVal("productFinish", "");
  setVal("productRate", "");
  setVal("productDiscount", 0);
  setVal("productDiscountedRate", "");
  setVal("productArea", "");
  setVal("productNotes", "");

  const productSearch = document.getElementById("productSearch");
  if (productSearch) productSearch.value = "";
}

function selectProduct(product) {
  document.getElementById("productId").value = product.id;
  document.getElementById("productName").value = product.name;
  document.getElementById("productDescription").value = product.description;
  document.getElementById("productFinish").value = product.finish;
  document.getElementById("productRate").value = product.rate;
  document.getElementById("productDiscount").value = product.discount || 0;
  document.getElementById("productDiscountedRate").value =
    product.discounted_rate || product.rate;
  document.getElementById("productArea").value = 1;
}
