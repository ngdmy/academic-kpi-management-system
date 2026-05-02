<!-- admin/teaching_plan.php (chỉ phần body) -->
<div class="container">
  <h3>Admin: Xây kế hoạch giảng dạy</h3>

  <div class="row mb-3">
    <div class="col-md-4">
      <label>Chương trình đào tạo</label>
      <select id="programSelect" class="form-control">
        <option value="">-- Chọn chương trình --</option>
      </select>
    </div>
    <div class="col-md-4">
      <label>Học phần</label>
      <select id="subjectSelect" class="form-control" disabled>
        <option value="">-- Chọn môn --</option>
      </select>
    </div>
    <div class="col-md-2">
      <label>Loại</label>
      <select id="planType" class="form-control">
        <option value="LT">Lý thuyết</option>
        <option value="TH">Thực hành</option>
      </select>
    </div>
    <div class="col-md-2">
      <label>&nbsp;</label>
      <button id="loadPlanBtn" class="btn btn-primary w-100">Tải kế hoạch</button>
    </div>
  </div>

  <div id="planArea" style="display:none">
    <table class="table table-bordered" id="planTable">
      <thead>
        <tr>
          <th>Tuần</th>
          <th>Tên đề mục (topic)</th>
          <th>Số giờ</th>
          <th>Nội dung / yêu cầu</th>
          <th>Chọn topic từ DB</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>

    <div class="mb-3">
      <button id="addRowBtn" class="btn btn-sm btn-outline-success">+ Thêm dòng</button>
      <button id="savePlanBtn" class="btn btn-success">Lưu kế hoạch</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const programSelect = document.getElementById('programSelect');
  const subjectSelect = document.getElementById('subjectSelect');
  const loadPlanBtn = document.getElementById('loadPlanBtn');
  const planType = document.getElementById('planType');
  const planArea = document.getElementById('planArea');
  const planTableBody = document.querySelector('#planTable tbody');
  const addRowBtn = document.getElementById('addRowBtn');
  const savePlanBtn = document.getElementById('savePlanBtn');

  // 1. Load programs (for admin's department)
  fetch('../ajax/get_admin_programs.php')
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        data.programs.forEach(p => {
          const o = document.createElement('option');
          o.value = p.program_code;
          o.textContent = p.program_name;
          programSelect.appendChild(o);
        });
      } else console.error(data.message);
    });

  // 2. Load subjects when program changed (use your existing get_subjects.php)
  programSelect.addEventListener('change', function(){
    const code = this.value;
    subjectSelect.innerHTML = '<option value="">-- Đang tải --</option>';
    subjectSelect.disabled = true;
    if (!code) {
      subjectSelect.innerHTML = '<option value="">-- Chọn môn --</option>';
      subjectSelect.disabled = true;
      return;
    }
    fetch(`../ajax/get_subjects.php?program_code=${code}`)
      .then(r => r.json())
      .then(data => {
        subjectSelect.innerHTML = '<option value="">-- Chọn môn --</option>';
        if (data.success && data.subjects) {
          data.subjects.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.display_text;
            subjectSelect.appendChild(opt);
          });
          subjectSelect.disabled = false;
        } else {
          subjectSelect.innerHTML = '<option value="">-- Không có môn --</option>';
        }
      });
  });

  // 3. Load plan (or topics fallback) when click load
  loadPlanBtn.addEventListener('click', function(){
    const subject_id = subjectSelect.value;
    const type = planType.value;
    if (!subject_id) return alert('Chọn môn trước');

    fetch(`../ajax/get_teaching_plan.php?subject_id=${subject_id}&type=${type}`)
      .then(r => r.json())
      .then(resp => {
        planArea.style.display = 'block';
        planTableBody.innerHTML = '';
        // resp.data is array
        if (resp.success && Array.isArray(resp.data)) {
          resp.data.forEach((row, idx) => {
            const week = row.week_number || (idx+1);
            const hours = row.hours || 0;
            const title = row.topic_title || row.topic_title || '';
            const content = row.content || '';
            const topicId = row.topic_id || row.id || '';

            const tr = document.createElement('tr');
            tr.innerHTML = `
              <td><input class="form-control" name="week" value="${week}"></td>
              <td><input class="form-control" name="title" value="${title}"></td>
              <td><input class="form-control" name="hours" value="${hours}"></td>
              <td><textarea class="form-control" name="content">${content}</textarea></td>
              <td>
                <select class="form-control select-topic">
                  <option value="">-- Chọn topic --</option>
                </select>
              </td>
            `;
            // store topic id in data attr
            tr.dataset.topicId = topicId;
            planTableBody.appendChild(tr);
          });

          // load subject_topics into each select
          loadSubjectTopicsIntoSelects(subject_id, type);
        }
      });
  });

  function loadSubjectTopicsIntoSelects(subject_id, type) {
    // call same endpoint but expecting topics
    fetch(`../ajax/get_subject_topics.php?subject_id=${subject_id}&type=${type}`)
      .then(r => r.json())
      .then(d => {
        // expect array in d.data or d.topics
        const topics = d.data || d.topics || [];
        document.querySelectorAll('.select-topic').forEach(sel => {
          sel.innerHTML = '<option value="">-- Chọn topic --</option>';
          topics.forEach(t => {
            const o = document.createElement('option');
            o.value = t.id;
            o.textContent = t.topic_title;
            sel.appendChild(o);
          });
        });
      }).catch(e => console.error(e));
  }

  // add blank row
  addRowBtn.addEventListener('click', ()=> {
    const rowCount = planTableBody.querySelectorAll('tr').length;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><input class="form-control" name="week" value="${rowCount+1}"></td>
      <td><input class="form-control" name="title"></td>
      <td><input class="form-control" name="hours" value="0"></td>
      <td><textarea class="form-control" name="content"></textarea></td>
      <td>
        <select class="form-control select-topic"><option value="">-- Chọn topic --</option></select>
      </td>
    `;
    planTableBody.appendChild(tr);
  });

  // save plan
  savePlanBtn.addEventListener('click', ()=>{
    const subject_id = subjectSelect.value;
    const type = planType.value;
    if (!subject_id) return alert('Chọn môn trước');

    const rows = Array.from(planTableBody.querySelectorAll('tr')).map(tr => {
      const week = tr.querySelector('[name="week"]').value || '';
      const hours = tr.querySelector('[name="hours"]').value || 0;
      const content = tr.querySelector('[name="content"]').value || '';
      const topicSelect = tr.querySelector('.select-topic');
      const tId = topicSelect ? topicSelect.value : null;
      const title = tr.querySelector('[name="title"]').value || '';
      return {
        week_number: parseInt(week),
        hours: parseInt(hours),
        topic_id: tId ? parseInt(tId) : null,
        content: content || title
      };
    });

    fetch('../ajax/save_teaching_plan.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ subject_id, type, rows })
    }).then(r=>r.json()).then(resp=>{
      if (resp.success) {
        alert('Lưu thành công');
      } else {
        alert('Lỗi: ' + (resp.message || 'Không lưu được'));
      }
    }).catch(e => { console.error(e); alert('Lỗin mạng') });
  });

});
</script>
    