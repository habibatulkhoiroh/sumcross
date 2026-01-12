<?php
// PHP hanya container
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>SumCross</title>
<style>
body {
    font-family: Arial, sans-serif;
    background:#eef5f7;
    text-align:center;
}
table {
    border-collapse: collapse;
    margin: 20px auto;
}
td {
    width: 50px;
    height: 50px;
    border: 1px solid #cfd8dc;
    font-size: 18px;
    cursor: pointer;
    background: #fff;
}
td.header {
    background: #b3d9ee;
    font-weight: bold;
    cursor: default;
}
td.selected { border: 3px solid #000; }
td.good { background: #a5d6a7 !important; }
td.bad { background: #ef9a9a !important; }
td.target-ok { background: #81c784 !important; }
td.target-bad { background: #e57373 !important; }

.top { font-size: 18px; }
button { margin: 5px; padding: 8px 14px; }
</style>
</head>
<body>

<h2>SumCross</h2>

<div class="top">
Level: <span id="level">1</span> |
❤️ <span id="life">3</span> |
💡 Hint: <span id="hintCount">3</span>
</div>

<button onclick="hint()">Hint</button>
<button onclick="newLevel()">Next Level</button>

<table id="grid"></table>

<script>
/* ================= CONFIG ================= */
const SIZE = 6;
const MAX_HINT = 3;

/* ================= STATE ================= */
let level = 1;
let life = 3;
let hintLeft = MAX_HINT;

let grid = [];
let solution = [];
let selected = [];
let rowTarget = [];
let colTarget = [];
let penalized = [];

/* ================= STORAGE ================= */
function saveGame() {
    localStorage.setItem("sumcross_save", JSON.stringify({
        level, life, hintLeft, grid, solution,
        selected, rowTarget, colTarget, penalized
    }));
}

function loadGame() {
    const data = localStorage.getItem("sumcross_save");
    if (!data) return false;
    const s = JSON.parse(data);
    ({level, life, hintLeft, grid, solution,
      selected, rowTarget, colTarget, penalized} = s);
    return true;
}

/* ================= LEVEL GENERATOR ================= */
function generateLevel() {
    hintLeft = MAX_HINT;
    grid = [];
    solution = [];
    selected = Array.from({length:SIZE},()=>Array(SIZE).fill(false));
    penalized = Array.from({length:SIZE},()=>Array(SIZE).fill(false));

    for (let r=0;r<SIZE;r++) {
        grid[r] = [];
        solution[r] = [];
        for (let c=0;c<SIZE;c++) {
            grid[r][c] = Math.floor(Math.random()*9)+1;
            solution[r][c] = Math.random() < 0.4;
        }
    }

    rowTarget = grid.map((row,r)=>
        row.reduce((s,v,c)=>solution[r][c]?s+v:s,0)
    );
    colTarget = grid[0].map((_,c)=>
        grid.reduce((s,row,r)=>solution[r][c]?s+row[c]:s,0)
    );
}

/* ================= BUILD GRID ================= */
function build() {
    document.getElementById("level").textContent = level;
    document.getElementById("life").textContent = life;
    document.getElementById("hintCount").textContent = hintLeft;

    const table = document.getElementById("grid");
    table.innerHTML = "";

    let tr = document.createElement("tr");
    tr.appendChild(document.createElement("td"));
    colTarget.forEach(v=>{
        let td=document.createElement("td");
        td.className="header";
        td.textContent=v;
        tr.appendChild(td);
    });
    table.appendChild(tr);

    for (let r=0;r<SIZE;r++) {
        tr=document.createElement("tr");
        let th=document.createElement("td");
        th.className="header";
        th.textContent=rowTarget[r];
        tr.appendChild(th);

        for (let c=0;c<SIZE;c++) {
            let cell=document.createElement("td");
            cell.textContent=grid[r][c];
            if (selected[r][c]) cell.classList.add("selected");
            cell.onclick=()=>toggle(r,c,cell);
            tr.appendChild(cell);
        }
        table.appendChild(tr);
    }
    validate(false);
}

/* ================= TOGGLE ================= */
function toggle(r,c,cell) {
    selected[r][c] = !selected[r][c];
    cell.classList.toggle("selected");
    validate(true);
}

/* ================= VALIDATION ================= */
function validate(applyPenalty) {
    document.querySelectorAll("td").forEach(td=>{
        td.classList.remove("good","bad","target-ok","target-bad");
    });

    let rowSum = Array(SIZE).fill(0);
    let colSum = Array(SIZE).fill(0);

    for (let r=0;r<SIZE;r++)
        for (let c=0;c<SIZE;c++)
            if (selected[r][c]) {
                rowSum[r] += grid[r][c];
                colSum[c] += grid[r][c];
            }

    let solved = true;

    for (let r=0;r<SIZE;r++)
        for (let c=0;c<SIZE;c++)
            if (selected[r][c]) {
                const cell = gridCell(r,c);
                const over = rowSum[r]>rowTarget[r] || colSum[c]>colTarget[c];

                if (solution[r][c] && !over) {
                    cell.classList.add("good");
                } else {
                    cell.classList.add("bad");
                    solved = false;
                    if (applyPenalty && !penalized[r][c]) {
                        penalized[r][c] = true;
                        life--;
                        document.getElementById("life").textContent = life;
                        if (life<=0) return gameOver();
                    }
                }
            }

    for (let r=0;r<SIZE;r++) {
        const h=document.getElementById("grid").rows[r+1].cells[0];
        if (rowSum[r]===rowTarget[r]) h.classList.add("target-ok");
        else if (rowSum[r]>rowTarget[r]) h.classList.add("target-bad");
        else solved=false;
    }

    for (let c=0;c<SIZE;c++) {
        const h=document.getElementById("grid").rows[0].cells[c+1];
        if (colSum[c]===colTarget[c]) h.classList.add("target-ok");
        else if (colSum[c]>colTarget[c]) h.classList.add("target-bad");
        else solved=false;
    }

    saveGame();
    if (solved) win();
}

/* ================= HELPERS ================= */
function gridCell(r,c){
    return document.getElementById("grid").rows[r+1].cells[c+1];
}

/* ================= HINT (TERBATAS) ================= */
function hint() {
    if (hintLeft <= 0) return alert("❌ Hint habis!");
    for (let r=0;r<SIZE;r++)
        for (let c=0;c<SIZE;c++)
            if (solution[r][c] && !selected[r][c]) {
                hintLeft--;
                document.getElementById("hintCount").textContent = hintLeft;
                toggle(r,c,gridCell(r,c));
                saveGame();
                return;
            }
}

/* ================= GAME FLOW ================= */
function win() {
    setTimeout(()=>{
        alert("🎉 Level Selesai!");
        level++;
        life = 3;
        generateLevel();
        build();
        saveGame();
    },200);
}

function gameOver() {
    alert("💀 Game Over");
    localStorage.removeItem("sumcross_save");
    level = 1;
    life = 3;
    generateLevel();
    build();
}

/* ================= START ================= */
if (!loadGame()) generateLevel();
build();
</script>

</body>
</html>
