{{-- Patient Information --}}
<section class="bg-gray-50 rounded-xl p-6 shadow-sm border border-gray-200 mb-6">
    <h3 class="text-2xl font-semibold text-blue-800 border-b border-gray-200 pb-3 mb-5">
        Patient Information
    </h3>
    <x-form.select 
            name="status" 
            label="Status" 
            :options="['pending' => 'Pending', 'completed' => 'Completed', 'in-progress' => 'In-progress']" 
            placeholder="Select Status" 
            required 
        />
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-3">
        <x-form.input 
            name="student_name" 
            label="Student Name" 
            required 
            class="uppercase"
        />
        <x-form.select 
            name="sex" 
            label="Sex" 
            :options="['Male' => 'Male', 'Female' => 'Female']" 
            placeholder="Select Sex" 
            required 
        />
        <x-form.input name="age" label="Age" type="number" required min="0" />
        <x-form.select 
            name="blood_type" 
            label="Blood Type" 
            :options="['A+' => 'A+', 'A-' => 'A-', 'B+' => 'B+', 'B-' => 'B-', 'AB+' => 'AB+', 'AB-' => 'AB-', 'O+' => 'O+', 'O-' => 'O-']" 
            placeholder="Select Blood Type" 
            required 
        />
    </div>
</section>

{{-- Blood Analysis --}}
<section class="bg-gray-50 rounded-xl p-6 shadow-sm border border-gray-200 mb-6">
    <h3 class="text-2xl font-semibold text-blue-800 border-b border-gray-200 pb-3 mb-5">
        Blood Analysis
    </h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <x-form.input name="rbc" label="RBC Count" />
        <x-form.input name="wbc" label="WBC Count" />
        <x-form.input name="platelet" label="Platelet Count" />
        <x-form.input name="hemoglobin" label="Hemoglobin" />
        <x-form.input name="hematocrit" label="Hematocrit" />
    </div>

    <h4 class="text-lg font-semibold text-blue-700 mt-6 mb-3">Differential Count</h4>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <x-form.input name="neutrophils" label="Neutrophils (%)" />
        <x-form.input name="lymphocytes" label="Lymphocytes (%)" />
        <x-form.input name="eosinophils" label="Eosinophils (%)" />
        <x-form.input name="basophils" label="Basophils (%)" />
        <x-form.input name="monocytes" label="Monocytes (%)" />
    </div>
</section>

{{-- Urine Analysis --}}
<section class="bg-gray-50 rounded-xl p-6 shadow-sm border border-gray-200 mb-6">
    <h3 class="text-2xl font-semibold text-blue-800 border-b border-gray-200 pb-3 mb-5">
        Urine Analysis
    </h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <x-form.select 
            name="color" 
            label="Color" 
            :options="['Clear'=>'Clear','Light Yellow'=>'Light Yellow','Yellow'=>'Yellow','Dark Yellow'=>'Dark Yellow','Amber'=>'Amber','Orange'=>'Orange','Red'=>'Red','Brown'=>'Brown','Cloudy'=>'Cloudy']" 
            placeholder="Color" 
        />
        <x-form.select 
            name="transparency" 
            label="Transparency" 
            :options="['Clear'=>'Clear','Slightly Cloudy'=>'Slightly Cloudy','Cloudy'=>'Cloudy','Turbid'=>'Turbid','Milky'=>'Milky']" 
            placeholder="Transparency" 
        />
        <x-form.select 
            name="protein" 
            label="Protein Level" 
            :options="['Negative'=>'Negative','Trace'=>'Trace','1+'=>'1+','2+'=>'2+','3+'=>'3+','4+'=>'4+']" 
            placeholder="Protein Level" 
        />
        <x-form.select 
            name="glucose" 
            label="Glucose Level" 
            :options="['Negative'=>'Negative','Trace'=>'Trace','+'=>'+','++'=>'++','+++'=>'+++','++++'=>'++++']" 
            placeholder="Glucose Level" 
        />
        <x-form.input name="specific_gravity" label="Specific Gravity" />
    </div>
</section>

{{-- X-ray Upload --}}
<section class="bg-gray-50 rounded-xl p-6 shadow-sm border border-gray-200 mb-6">
    <h3 class="text-2xl font-semibold text-blue-800 border-b border-gray-200 pb-3 mb-5">
        X-Ray Image (Optional)
    </h3>
    <div>
        <label for="xray_image" class="block text-sm font-medium text-gray-700 mb-2">
            Upload X-ray Image
        </label>
        <input 
            type="file" 
            name="xray_image" 
            id="xray_image" 
            accept="image/*" 
            class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring focus:ring-blue-200"
            onchange="previewXray(event)"
        >

        {{-- Preview Container --}}
        <div id="xray_preview_container" class="mt-4 {{ isset($labtest) && $labtest->xray_image ? '' : 'hidden' }}">
            <p class="text-sm text-gray-600 mb-2">Preview:</p>
            <img 
                id="xray_preview" 
                src="{{ isset($labtest) && $labtest->xray_image ? asset('storage/' . $labtest->xray_image) : '' }}" 
                class="max-h-64 rounded-lg border border-gray-200 shadow-sm"
            >
        </div>
    </div>
</section>
<script>
function previewXray(event) {
    const input = event.target;
    const previewContainer = document.getElementById('xray_preview_container');
    const previewImage = document.getElementById('xray_preview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImage.src = e.target.result;
            previewContainer.classList.remove('hidden');
        }
        reader.readAsDataURL(input.files[0]);
    } else {
        previewContainer.classList.add('hidden');
        previewImage.src = '';
    }
}
</script>
