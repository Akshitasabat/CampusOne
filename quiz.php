<?php
require 'config.php';
if (!isset($_SESSION['student_id'])) { header('Location: index.php'); exit; }
require 'header.php';
?>

<div class="container-sm">
  <h1 class="page-title">Online Quiz</h1>
  <p class="page-subtitle">Web Development — 10 Questions</p>

  <!-- Start -->
  <div id="quiz-start" class="card text-center">
    <div style="font-size:48px;margin-bottom:12px;">🧠</div>
    <h2 style="border:none;padding:0;">Ready to test your knowledge?</h2>
    <p style="font-size:14px;color:#6b7280;margin:10px 0 20px;">
      10 questions on HTML, CSS &amp; JavaScript.
    </p>
    <button class="btn btn-navy" onclick="startQuiz()">Start Quiz</button>
  </div>

  <!-- Question -->
  <div id="quiz-question" style="display:none;">
    <div class="card">
      <div class="quiz-progress">
        <div class="quiz-progress-bar" id="quiz-progress-bar" style="width:0%"></div>
      </div>
      <p id="quiz-q-num" style="font-size:12px;color:#6b7280;margin-bottom:10px;"></p>
      <h3 id="quiz-q-text" style="font-size:16px;font-weight:600;margin-bottom:18px;color:#0d1b6e;"></h3>
      <div id="quiz-options"></div>
      <p id="quiz-feedback" style="font-size:13px;font-weight:500;margin:10px 0 4px;"></p>
      <div style="text-align:right;margin-top:8px;">
        <button id="quiz-next" class="btn btn-navy btn-sm" onclick="nextQuestion()" style="display:none;">Next →</button>
      </div>
    </div>
  </div>

  <!-- Result -->
  <div id="quiz-result" class="card text-center" style="display:none;">
    <div style="font-size:40px;margin-bottom:8px;">🎯</div>
    <div style="font-size:52px;font-weight:700;color:#0d1b6e;font-family:'Lora',serif;" id="quiz-final-score"></div>
    <p style="color:#6b7280;font-size:14px;margin:4px 0;">Your Score</p>
    <div style="font-size:28px;font-weight:700;color:#c0392b;" id="quiz-final-pct"></div>
    <p id="quiz-result-msg" style="font-size:15px;margin-top:12px;color:#0d1b6e;font-weight:600;"></p>
    <button class="btn btn-navy" style="margin-top:20px;" onclick="startQuiz()">Retake Quiz</button>
  </div>
</div>

<script>
const QUESTIONS = [
  {q:'What does HTML stand for?',opts:['Hyper Text Markup Language','High Text Machine Language','Hyper Tabular Markup Logic','None of the above'],ans:0},
  {q:'Which CSS property changes text color?',opts:['font-color','text-color','color','foreground'],ans:2},
  {q:'Which tag is used for the largest heading in HTML?',opts:['<h6>','<heading>','<h1>','<head>'],ans:2},
  {q:'What does DOM stand for?',opts:['Document Object Model','Data Object Method','Document Oriented Markup','Display Object Module'],ans:0},
  {q:'Which JS method selects an element by its ID?',opts:['querySelector()','getElementById()','getElement()','selectById()'],ans:1},
  {q:'Which CSS property is used for flexbox?',opts:['display:grid','display:flex','display:block','display:inline'],ans:1},
  {q:'Correct way to write a JS comment?',opts:['<!-- comment -->','// comment','** comment **','## comment'],ans:1},
  {q:'Which HTML element links an external CSS file?',opts:['<style>','<css>','<link>','<script>'],ans:2},
  {q:'In CSS, "px" stands for?',opts:['Percentage','Pixel','Point size','Proportional x'],ans:1},
  {q:'Which method adds an item at the end of a JS array?',opts:['push()','pop()','shift()','append()'],ans:0},
];

let idx=0, score=0, answered=false;

function startQuiz(){
  idx=0; score=0; answered=false;
  document.getElementById('quiz-start').style.display='none';
  document.getElementById('quiz-question').style.display='block';
  document.getElementById('quiz-result').style.display='none';
  loadQ();
}

function loadQ(){
  answered=false;
  const q=QUESTIONS[idx];
  document.getElementById('quiz-q-num').textContent=`Question ${idx+1} of ${QUESTIONS.length}`;
  document.getElementById('quiz-q-text').textContent=q.q;
  document.getElementById('quiz-progress-bar').style.width=((idx/QUESTIONS.length)*100)+'%';
  const opts=document.getElementById('quiz-options');
  opts.innerHTML='';
  q.opts.forEach((o,i)=>{
    const d=document.createElement('div');
    d.className='quiz-option'; d.textContent=o;
    d.onclick=()=>pick(i,d);
    opts.appendChild(d);
  });
  document.getElementById('quiz-next').style.display='none';
  document.getElementById('quiz-feedback').textContent='';
}

function pick(i,el){
  if(answered) return; answered=true;
  const correct=QUESTIONS[idx].ans;
  document.querySelectorAll('.quiz-option').forEach(o=>o.onclick=null);
  el.classList.add(i===correct?'correct':'wrong');
  if(i!==correct) document.querySelectorAll('.quiz-option')[correct].classList.add('correct');
  const fb=document.getElementById('quiz-feedback');
  if(i===correct){ score++; fb.textContent='✓ Correct!'; fb.style.color='#2e7d32'; }
  else           { fb.textContent='✗ Wrong. Correct answer highlighted.'; fb.style.color='#c62828'; }
  document.getElementById('quiz-next').style.display='inline-block';
}

function nextQuestion(){
  idx++;
  if(idx>=QUESTIONS.length){
    document.getElementById('quiz-question').style.display='none';
    document.getElementById('quiz-result').style.display='block';
    const pct=Math.round((score/QUESTIONS.length)*100);
    document.getElementById('quiz-final-score').textContent=`${score}/${QUESTIONS.length}`;
    document.getElementById('quiz-final-pct').textContent=pct+'%';
    document.getElementById('quiz-result-msg').textContent=pct>=80?'🎉 Excellent!':pct>=60?'👍 Good effort!':'📚 Keep studying!';
  } else { loadQ(); }
}
</script>
</body>
</html>
