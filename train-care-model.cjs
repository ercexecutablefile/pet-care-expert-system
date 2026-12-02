// Run with Node.js to regenerate care-model.json.
const samples = {
  "play": [
    "play games",
    "bored pet",
    "enrichment toys",
    "fun activities",
    "puzzle toy",
    "indoor games",
    "playtime exercise",
    "keep entertained",
    "bored indoors",
    "what toys"
  ],
  "training": [
    "teach sit",
    "train puppy",
    "reward good behavior",
    "learn commands",
    "obedience practice",
    "teach stay",
    "training treats",
    "recall command",
    "train tricks",
    "teach come"
  ],
  "scratching": [
    "scratch sofa",
    "scratching furniture",
    "claw couch",
    "scratching post",
    "scratches carpet",
    "claws on furniture",
    "scratched chair",
    "scratch the bed",
    "cat scratching furniture",
    "protect couch"
  ],
  "grooming": [
    "brush fur",
    "groom coat",
    "shedding hair",
    "comb tangled fur",
    "grooming brush",
    "hair all over",
    "brush my cat",
    "dog shedding",
    "coat brushing",
    "grooming routine"
  ],
  "unknown": [
    "weather forecast",
    "football score",
    "school homework",
    "why",
    "how",
    "unknown",
    "flying fish",
    "what is this",
    "where is it",
    "my pet is sick",
    "what can i do",
    "how are you"
  ]
};
const labels = Object.keys(samples);
const data = labels.flatMap((label, index) => samples[label].map(text => [text, index]));
const vocab = [...new Set(data.flatMap(([text]) => text.match(/[a-z]+/g)))].sort();
const train = function(vocab,labels,data){
 let seed=43;
 const rand=()=>{seed=(Math.imul(seed,1664525)+1013904223)>>>0;return seed/4294967296;};
 const layer=(n,m)=>Array.from({length:m},()=>Array.from({length:n+1},()=>.5*(rand()-.5)));
 const model=[layer(vocab.length,24),layer(24,16),layer(16,labels.length)];
 for(let epoch=0;epoch<380;epoch++){
   for(let i=0;i<data.length;i++){
     const [sentence,y]=data[(epoch+i)%data.length];
     const tokens=new Set(sentence.match(/[a-z]+/g));
     const activations=[vocab.map(w=>Number(tokens.has(w)))];
     for(const [j,weights] of model.entries()){
       const prev=activations[j];
       const a=weights.map(row=>prev.reduce((v,x,k)=>v+x*row[k],row.at(-1)));
       if(j<2)activations.push(a.map(x=>Math.max(0,x)));
       else {const ex=a.map(x=>Math.exp(x-Math.max(...a)));const s=ex.reduce((v,x)=>v+x,0);activations.push(ex.map(x=>x/s));}
     }
     let delta=activations[3].map((x,k)=>x-Number(k===y));
     for(let j=2;j>=0;j--){
       const prev=activations[j], weights=model[j];
       const next=prev.map((x,k)=>x<=0?0:weights.reduce((v,row,l)=>v+row[k]*delta[l],0));
       weights.forEach((row,l)=>{prev.forEach((x,k)=>{row[k]-=.035*delta[l]*x;});row[row.length-1]-=.035*delta[l];});
       delta=next;
     }
   }
 }
 return {vocab,labels,layers:model.map(l=>l.map(r=>r.map(x=>Number(x.toFixed(5)))))};
};
process.stdout.write(JSON.stringify(train(vocab, labels, data)) + '\n');
