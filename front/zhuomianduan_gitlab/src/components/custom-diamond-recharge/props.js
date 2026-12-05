export const props = {
  qrSrc: {
    type: String,
    default: ''
  },
  options: {
    type: Array,
    default: () => [
      { diamonds: 100, price: 100 },
      { diamonds: 200, price: 185 },
      { diamonds: 300, price: 288 },
      { diamonds: 400, price: 300 },
      { diamonds: 500, price: 350 },
      { diamonds: 1000, price: 600 }
    ]
  }
}

