
function wave(str){
const result = [];

for(let i =0;i < str.length;i++){
const before =str.slice(0,i);
const target = str[i];
const after =str.slice(i+1);

const wavedWord = before+target.toUpperCase() +after;

result.push(wavedWord);

}
return result;

}
