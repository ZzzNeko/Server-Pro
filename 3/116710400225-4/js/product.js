export class Product {
  constructor(code, name, description, stock, properties) {
    this.code = code;
    this.name = name;
    this.description = description;
    this.stock = stock;
    this.properties = properties;
  }

  renderListItem() {
    return `<li class="product-item" data-code="${this.code}">${this.name} (${this.code})</li>`;
  }

  renderDetail() {
    let props = "";
    for (const key in this.properties) {
      const value = this.properties[key];
      const text = Array.isArray(value) ? value.join(", ") : value;
      props += `<li>${key}: ${text}</li>`;
    }

    return `
      <h2>${this.name}</h2>
      <p>รหัสสินค้า: ${this.code}</p>
      <p>รายละเอียด: ${this.description}</p>
      <p>จำนวนสต็อก: ${this.stock}</p>
      <ul>${props}</ul>
    `;
  }
}