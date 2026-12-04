<div class="card">
  <div class="card-body">
    <form action="{{ route('bulk-students.edit') }}" method="POST">
      @csrf
      <!-- Include form fields for editing students. Add necessary fields as needed. -->
      <div class="form-group">
        <label for="students"><strong>Enter Student Data for Editing:</strong></label>
        <textarea name="students" id="students" rows="10" class="form-control"
                  placeholder="Paste CSV data or student details here..."></textarea>
      </div>
      <button type="submit" class="btn btn-warning">Edit Students</button>
    </form>
  </div>
</div>
