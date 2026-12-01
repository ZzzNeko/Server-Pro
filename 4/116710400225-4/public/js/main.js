const link4Band = document.getElementById("link4Band");
const link5Band = document.getElementById("link5Band");
const link6Band = document.getElementById("link6Band");
const resistorImg = document.getElementById("resistorImg");
const resultText = document.getElementById("resultText");

const cols = [
  document.getElementById("col1"),
  document.getElementById("col2"),
  document.getElementById("col3"),
  document.getElementById("col4"),
  document.getElementById("col5"),
  document.getElementById("col6")
];

const overlays = [
  document.getElementById("overlay1"),
  document.getElementById("overlay2"),
  document.getElementById("overlay3"),
  document.getElementById("overlay4"),
  document.getElementById("overlay5"),
  document.getElementById("overlay6")
];

const bands = [
  document.getElementById("band1"),
  document.getElementById("band2"),
  document.getElementById("band3"),
  document.getElementById("band4"),
  document.getElementById("band5"),
  document.getElementById("band6")
];

let currentMode = 4;

function formatResistance(value) {
  if (value >= 1000000) return parseFloat((value / 1000000).toFixed(2)) + " MΩ";
  if (value >= 1000) return parseFloat((value / 1000).toFixed(2)) + " kΩ";
  return parseFloat(value.toFixed(2)) + " Ω";
}

const colorHexMap = {
  "black": "#1e1e1e",
  "brown": "#793802",
  "red": "#d32f2f",
  "orange": "#f57c00",
  "yellow": "#fbc02d",
  "green": "#388e3c",
  "blue": "#1976d2",
  "violet": "#7b1fa2",
  "gray": "#616161",
  "white": "#f5f5f5",
  "gold": "#d4af37",
  "silver": "#c0c0c0",
  "none": "#fde1c7cb"
};

function updateColors() {
  bands.forEach((select, index) => {
    const optionText = select.options[select.selectedIndex].text;
    const colorName = optionText.split(" ")[0].toLowerCase();
    const hex = colorHexMap[colorName] || "transparent";

    document.getElementById(`color${index + 1}`).style.backgroundColor = hex;
    document.getElementById(`overlay${index + 1}`).style.backgroundColor = hex;
  });
}

function calculateResistance() {
  const v1 = parseInt(bands[0].value);
  const v2 = parseInt(bands[1].value);
  const v3 = parseInt(bands[2].value);
  const multiplier = parseFloat(bands[3].value);

  const tolParts = bands[4].options[bands[4].selectedIndex].text.split(" ");
  const tolerance = tolParts[1] ? tolParts[1] : "";

  const ppmParts = bands[5].options[bands[5].selectedIndex].text.split(" ");
  const ppm = (ppmParts[1] && ppmParts[2]) ? `${ppmParts[1]} ${ppmParts[2]}` : "";

  let resistance = 0;

  if (currentMode === 4) {
    resistance = (v1 * 10 + v2) * multiplier;
    resultText.innerText = `Resistance: ${formatResistance(resistance)} ${tolerance}`;
  } else if (currentMode === 5) {
    resistance = (v1 * 100 + v2 * 10 + v3) * multiplier;
    resultText.innerText = `Resistance: ${formatResistance(resistance)} ${tolerance}`;
  } else if (currentMode === 6) {
    resistance = (v1 * 100 + v2 * 10 + v3) * multiplier;
    resultText.innerText = `Resistance: ${formatResistance(resistance)} ${tolerance} (${ppm.replace('(', '').replace(')', '')})`;
  }

  updateColors();
}

function setMode(mode) {
  currentMode = mode;
  resistorImg.src = `./image/${mode}band.png`;

  document.querySelector('.resistor-wrapper').className = `resistor-wrapper mode-${mode}`;

  let visibleIndices = [];
  if (mode === 4) visibleIndices = [0, 1, 3, 4];
  else if (mode === 5) visibleIndices = [0, 1, 2, 3, 4];
  else if (mode === 6) visibleIndices = [0, 1, 2, 3, 4, 5];

  cols.forEach((col, idx) => {
    if (visibleIndices.includes(idx)) {
      col.style.display = "flex";
      overlays[idx].style.display = "block";
    } else {
      col.style.display = "none";
      overlays[idx].style.display = "none";
    }
  });

  calculateResistance();
}

link4Band.addEventListener("click", function (event) {
  event.preventDefault();
  setMode(4);
});

link5Band.addEventListener("click", function (event) {
  event.preventDefault();
  setMode(5);
});

link6Band.addEventListener("click", function (event) {
  event.preventDefault();
  setMode(6);
});

document.querySelectorAll(".band-select").forEach(select => {
  select.addEventListener("change", calculateResistance);
});

setMode(4);