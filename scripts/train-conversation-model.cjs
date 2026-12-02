// Run with Node.js to regenerate conversation-intents.json.
const samples = {
  "greeting": [
    "hello",
    "hi",
    "hey",
    "good morning",
    "hello there",
    "hey there",
    "good afternoon",
    "hi pet care",
    "good evening"
  ],
  "thanks": [
    "thanks",
    "thank you",
    "thanks a lot",
    "thank you very much",
    "appreciate it",
    "many thanks",
    "okay thanks",
    "salamat"
  ],
  "uncertain": [
    "i dont know",
    "i do not know",
    "not sure",
    "im unsure",
    "i am not certain",
    "no idea",
    "i cant tell",
    "not really sure",
    "i didnt see",
    "di ko kabalo",
    "wa ko kabalo",
    "i am unsure"
  ],
  "help": [
    "what can you do",
    "how does this work",
    "what can i ask",
    "can you help me",
    "help me get started",
    "how do i use this",
    "what topics do you cover"
  ],
  "unknown": [
    "hi my dog is sick",
    "my cat is limping",
    "what should i do",
    "when did it start",
    "i dont know what my dog ate",
    "why is my dog itchy",
    "what food is good",
    "hi how do i wash a dog",
    "he has a rash",
    "is it normal",
    "okay",
    "dog",
    "cat",
    "good boy",
    "can a dog eat rice",
    "she keeps hiding"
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
