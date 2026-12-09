(function () {
    'use strict';

    const root = document.documentElement;
    const language = window.BCMS_LANGUAGE || root.lang || 'my';
    if (language !== 'en') {
        root.lang = 'my';
        return;
    }

    root.lang = 'en';

    const translations = {
        'အခြေအနေများကို': 'Statuses',
        'ဤနေရာမှ စောင့်ကြည့်နိုင်ပါသည်။': 'Monitor the statuses from here.',
        'လုပ်ငန်းစီမံခန့်ခွဲမှု အခြေအနေများကို': 'Project Management Statuses',
        'လုပ်ငန်းစီမံခန့်ခွဲမှုအတွက်': 'For Project Management',
        'လုပ်ဆောင်ချက်များ': 'Actions',
        'လတ်တလော': 'Recently',
        'မှတ်ပုံတင်ထားသော': 'Registered',
        'လုပ်ငန်း': 'Project',
        'မင်္ဂလာပါ': 'Welcome',
        'အနှစ်ချုပ်ကတ်များ': 'Summary',
        'စုစုပေါင်းလုပ်ငန်း': 'Total Projects',
        'ဆောင်ရွက်ဆဲလုပ်ငန်း': 'Ongoing Projects',
        'ပြီးစီးသောလုပ်ငန်း': 'Completed Projects',
        'ဆုံးဖြတ်ချက်ချရန်ကျန်ရှိမှု': 'Pending Decisions',
        'အမြန်လုပ်ဆောင်ရန်': 'Quick Actions',
        'လုပ်ငန်းစီမံခန့်ခွဲမှုအတွက် လုပ်ဆောင်ချက်များ': 'Actions for project management',
        'လုပ်ငန်းအသစ်ထည့်ရန်': 'Add New Project',
        '+ လုပ်ငန်းအသစ်ထည့်ရန်': '+ Add New Project',
        'လုပ်ငန်းစာရင်းကြည့်ရန်': 'View Project List',
        'Refine သို့သွားရန်': 'Go to Refine',
        'နောက်ဆုံးထည့်သွင်းထားသော လုပ်ငန်းများ': 'Recently Added Projects',
        'လတ်တလော မှတ်ပုံတင်ထားသော လုပ်ငန်း ၅ ခု': 'The 5 most recently registered projects',
        'အားလုံးကြည့်ရန်': 'View All',
        'လက်ရှိတွင် လုပ်ငန်းမှတ်တမ်း မရှိသေးပါ။ လုပ်ငန်းအသစ်တစ်ခု စတင်ထည့်သွင်းနိုင်ပါသည်။': 'There are currently no project records. You can add a new project.',
        'လုပ်ငန်းကုဒ်': 'Project Code',
        'လုပ်ငန်းအမည်': 'Project Name',
        'အခြေအနေ': 'Status',
        'ပြီးစီးမှု': 'Completion',
        'ထည့်သွင်းသည့်ရက်': 'Created Date',
        'စီစဉ်ဆဲ': 'Planned',
        'ဆောင်ရွက်ဆဲ': 'Ongoing',
        'ပြီးစီး': 'Completed',
        'ယာယီရပ်ဆိုင်း': 'On Hold',
        'ပယ်ဖျက်': 'Cancelled',
        'မသတ်မှတ်ရသေး': 'Not specified',
        'လုပ်ငန်းများ': 'Projects',
        'လုပ်ငန်းအသေးစိတ်': 'Project Details',
        'နောက်သို့': 'Back',
        'ပြင်ရန်': 'Edit',
        'ဖျက်ရန်': 'Delete',
        'လုပ်ငန်းအခြေခံအချက်အလက်များ': '1. Basic Project Information',
        'ဘဏ္ဍာငွေဆိုင်ရာ အချက်အလက်များ': '2. Budget Information',
        'လုပ်ငန်းဆောင်ရွက်သည့်အဖွဲ့ အချက်အလက်များ': '3. Developer / Implementing Team',
        'လုပ်ငန်းတိုးတက်မှု မှတ်တမ်းများ': '4. Progress Records',
        'လုပ်ငန်းခွင်စစ်ဆေးမှု မှတ်တမ်းများ': '5. Site Inspection Records',
        'လုပ်ငန်းဆောင်ရွက်မှု အဆင့် ၄ ဆင့်': '4-Stage Project Workflow',
        'အချက်အလက်စုဆောင်းခြင်းနှင့် သိမ်းဆည်းခြင်း': 'Collect & Store',
        'အချက်အလက်များ ပြန်လည်စစ်ဆေးပြုပြင်ခြင်း': 'Refine',
        'အစီရင်ခံစာပြုစုခြင်းနှင့် သုံးသပ်ခြင်း': 'Report & Analyze',
        'စီမံခန့်ခွဲမှုဆုံးဖြတ်ချက်ချမှတ်ခြင်း': 'Make Decision',
        'လက်ရှိအဆင့်': 'Current Stage',
        'နောက်အဆင့်သို့ ဆက်သွားမည်': 'Proceed to Next Stage',
        'Workflow ကို နောက်တစ်ဆင့်သို့ ပြောင်းလဲမှာ သေချာပါသလား။': 'Are you sure you want to move the workflow to the next stage?',
        'Workflow Complete ဖြစ်ပါမည်။': 'The workflow will be complete.',
        'ဆုံးဖြတ်ချက်များ ဆောင်ရွက်ရန် ကျန်ရှိနေပါသေးသည်။': 'Pending decisions remain to be completed.',
        'စုစုပေါင်း ဆုံးဖြတ်ချက်': 'Total decisions',
        'မပြီးသေးသော ဆုံးဖြတ်ချက်': 'Incomplete decisions',
        'ဆုံးဖြတ်ချက်အားလုံး ပြီးစီးမှသာ': 'The workflow is complete only when',
        'ဆောင်ရွက်နေသော ဆုံးဖြတ်ချက်များ ကြည့်ရန်': 'View Decisions',
        'ဆုံးဖြတ်ချက်များ ကြည့်ရန်': 'View Decisions',
        '+ ဆုံးဖြတ်ချက်အသစ် ထည့်ရန်': '+ Add New Decision',
        'လုပ်ငန်းအမျိုးအစား': 'Work Category',
        'အဆောက်အဦအမျိုးအစား': 'Construction Type',
        'Engineering အမျိုးအစား': 'Engineering Type',
        'အဆောက်အဦအရေအတွက်': 'Building Count',
        'အထပ်အရေအတွက်': 'Floors',
        'ဧရိယာအကျယ်အဝန်း': 'Area Size',
        'Building Style': 'Building Style',
        'ဝန်ကြီးဌာန / အဖွဲ့အစည်း': 'Ministry / Organization',
        'ဆောင်ရွက်သည့်အဖွဲ့အစည်း': 'Executing Body',
        'ဘဏ္ဍာနှစ်': 'Fiscal Year',
        'လုပ်ငန်းပြီးစီးမှု': 'Completion Percentage',
        'စတင်သိမ်းဆည်းသည့်ရက်': 'Created Date',
        'တည်နေရာ': 'Location',
        'Longitude': 'Longitude',
        'Latitude': 'Latitude',
        'မှတ်ချက်': 'Remarks',
        'အတည်ပြုအမိန့်': 'Approval Order',
        'ခန့်မှန်းကုန်ကျစရိတ် (သန်း)': 'Estimated Cost (Million)',
        'လုပ်ငန်းတန်ဖိုး': 'Work Value',
        'ဘဏ္ဍာငွေအမျိုးအစား': 'Budget Type',
        'ရန်ပုံငွေအမျိုးအစား': 'Fund Type',
        'လုပ်ငန်းဆောင်ရွက်သည့်စနစ်': 'Tender System',
        'စည်းမျဉ်းစည်းကမ်း စစ်ဆေးမှု': 'Compliance Check',
        'စစ်ဆေးပြီး': 'Checked',
        'မစစ်ဆေးရသေး': 'Not Checked',
        '+ တိုးတက်မှုမှတ်တမ်းအသစ်': '+ Add Progress Record',
        'တိုးတက်မှုမှတ်တမ်း မရှိသေးပါ။': 'No progress records yet.',
        'မှတ်ချက်': 'Remarks',
        'မှတ်တမ်း ID': 'Record ID',
        '+ စစ်ဆေးမှုမှတ်တမ်းအသစ်': '+ Add Inspection Record',
        'မှတ်တမ်းအားလုံးကြည့်ရန်': 'View All Records',
        'လုပ်ငန်းခွင်စစ်ဆေးမှုမှတ်တမ်း မရှိသေးပါ။': 'No site inspection records yet.',
        'စစ်ဆေးမှုအခြေအနေ': 'Inspection Status',
        'တွေ့ရှိချက် စုစုပေါင်း': 'Total Observations',
        'ဖြေရှင်းရန်ကျန်ရှိ': 'Open Items',
        'အထွေထွေမှတ်ချက်': 'General Remarks',
        'စစ်ဆေးမှု ID': 'Inspection ID',
        'စစ်ဆေးရန်ကျန်ရှိ': 'Pending',
        'ပြီးစီး': 'Completed',
        'အထူးဂရုပြုရန်လိုအပ်': 'Needs Attention',
        'ဆောင်ရွက်မှုပုံစံ': 'Developer Type',
        'ဆောင်ရွက်သည့်အဖွဲ့အမည်': 'Developer / Organization Name',
        'တာဝန်ခံအမည်': 'Responsible Person',
        'တာဝန်ခံရာထူး': 'Position',
        'လိပ်စာ': 'Address',
        'ဖုန်းနံပါတ်': 'Phone Number',
        'အီးမေးလ်': 'Email',
        'ပရောဂျက်': 'Project',
        'ရှာဖွေပါ': 'Search',
        'ရှာမည်': 'Search',
        'ပြင်ဆင်မည်': 'Save',
        'ဖျက်မည်': 'Delete',
        'ကြည့်ရန်': 'View',
        'အသစ်ထည့်ရန်': 'Add',
        'ပြင်ဆင်ရန်': 'Edit',
        'သိမ်းဆည်းမည်': 'Save',
        'မလုပ်တော့ပါ': 'Cancel',
        'ရွေးချယ်ပါ': 'Select',
        'အားလုံး': 'All',
        'အခြေအနေအားလုံး': 'All Statuses',
        'ဦးစားပေးမှုအားလုံး': 'All Priorities',
        'စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်များ': 'Management Decisions',
        'ဆုံးဖြတ်ချက်မှတ်တမ်းများ': 'Decision Records',
        'ဆုံးဖြတ်ချက် စုစုပေါင်း': 'Total Decisions',
        'စတင်ရန်ကျန်ရှိ': 'Open',
        'ဆောင်ရွက်နေဆဲ': 'In Progress',
        'ပြီးစီးပြီး': 'Completed',
        'ဦးစားပေးဆောင်ရွက်ရန်': 'High / Critical',
        'ဆုံးဖြတ်ချက်': 'Decision',
        'Project': 'Project',
        'ဦးစားပေးမှု': 'Priority',
        'ဆုံးဖြတ်သည့်ရက်': 'Decision Date',
        'ပြန်လည်စစ်ဆေးမည့်ရက်': 'Follow-up Date',
        'လုပ်ဆောင်ချက်': 'Actions',
        'ဆုံးဖြတ်ချက်မှတ်တမ်း မရှိသေးပါ။': 'No decision records yet.',
        'ဆုံးဖြတ်ချက်အသစ်': 'New Decision',
        'စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်မှတ်တမ်း': 'Management Decision Record',
        'လုပ်ငန်းနှင့် ဆုံးဖြတ်ချက်အချက်အလက်': 'Project and Decision Information',
        'ရွေးချယ်နိုင်သော Project မရှိသေးပါ။': 'No selectable projects are available.',
        'လုပ်ငန်းရွေးချယ်ပါ': 'Select a project',
        'ဆုံးဖြတ်ချက်ခေါင်းစဉ်': 'Decision Title',
        'တွေ့ရှိထားသော ပြဿနာ': 'Identified Issue',
        'ဆန်းစစ်သုံးသပ်ချက်': 'Analysis',
        'ချမှတ်လိုက်သော ဆုံးဖြတ်ချက်': 'Decision Description',
        'လုပ်ဆောင်ရမည့်အစီအစဉ်': 'Action Plan',
        'ဦးစားပေးမှုနှင့် အချိန်သတ်မှတ်ချက်': 'Priority and Schedule',
        'ဦးစားပေးအဆင့်': 'Priority',
        'ရွေးချယ်နိုင်သော ဦးစားပေးအဆင့်': 'Priority',
        'အစီရင်ခံစာနှင့် သုံးသပ်ချက်': 'Reports & Analysis',
        'အစီရင်ခံစာ စစ်ထုတ်ခြင်း': 'Report Filters',
        'စီမံကိန်းအားလုံး': 'All Projects',
        'စတင်ရက်စွဲ': 'From Date',
        'ပြီးဆုံးရက်စွဲ': 'To Date',
        'စာမျက်နှာထုတ်မည်': 'Print',
        'အသေးစိတ်': 'Details',
        'ရက်စွဲ': 'Date',
        'စီမံကိန်း': 'Project',
        'တိုးတက်မှု': 'Progress',
        'ဖော်ပြချက်': 'Description',
        'နောက်ဆုံး တိုးတက်မှုမှတ်တမ်းများ': 'Recent Progress Records',
        'ပင်မမီနူး': 'Main Menu',
        'Dashboard': 'Dashboard',
        'ဒေတာစီမံခန့်ခွဲမှု': 'Data Management',
        'Refine အချက်အလက်ပြုပြင်ခြင်း': 'Refine Data',
        'တည်နေရာနှင့် စနစ်': 'Location & System',
        'လုပ်ငန်းတည်နေရာ': 'Project Locations',
        'ထွက်ရန်': 'Logout',
        'ဘာသာစကား': 'Language',
        'မြန်မာ': 'Myanmar',
        'English': 'English',
        'Administrator Account': 'Administrator Account',
        'စနစ်အတွင်း ဝင်ရောက်ရန်': 'Sign in to the system',
        'အသုံးပြုသူအမည်': 'Username',
        'စကားဝှက်': 'Password',
        'ဝင်ရောက်မည်': 'Sign In',
        'ဝင်ရောက်ရန်': 'Login',
        'အဆောက်အဦနှင့် လုပ်ငန်းစီမံခန့်ခွဲမှုစနစ်': 'Building and project management system',
        'လုပ်ငန်းစီမံခန့်ခွဲမှု အခြေအနေများကို ဤနေရာမှ စောင့်ကြည့်နိုင်ပါသည်။': 'Monitor project management statuses from here.',
        'လုပ်ငန်းစီမံခန့်ခွဲမှု': 'Project Management',
        '+ ထည့်ရန်': '+ Add',
        'လုပ်ငန်းအသစ်ကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။': 'The new project was saved successfully.',
        'လုပ်ငန်းအချက်အလက် ပြင်ဆင်ပြီးပါပြီ။': 'Project information was updated successfully.',
        'လုပ်ငန်းကို ဖျက်ပြီးပါပြီ။': 'The project was deleted successfully.',
        'လုပ်ငန်းကုဒ်၊ အမည်၊ အဖွဲ့အစည်း ရှာရန်': 'Search by project code, name or organization',
        'ရှာဖွေရန်': 'Search',
        'ရှင်းလင်းရန်': 'Clear',
        'လုပ်ငန်းအချက်အလက် မရှိသေးပါ': 'No project records',
        'လုပ်ငန်းအသစ်ထည့်ရန် ခလုတ်ကို နှိပ်ပါ။': 'Click the add-new-project button.',
        'စဉ်': 'No.',
        'လုပ်ငန်းအခြေအနေ': 'Project Status',
        'Workflow': 'Workflow',
        'လုပ်ဆောင်ချက်': 'Actions',
        'ရင်းလင်း': 'Clear'
        ,
        'လုပ်ငန်းအသစ်ထည့်ခြင်း': 'Create New Project',
        'လုပ်ငန်းအချက်အလက်များကို အဆင့်ဆင့်ဖြည့်သွင်းပါ': 'Enter project information step by step',
        'လုပ်ငန်းပြင်ဆင်ခြင်း': 'Edit Project',
        'လုပ်ငန်းအချက်အလက်ကို ပြင်ဆင်ပါ': 'Edit project information',
        'လုပ်ငန်းကုဒ် *': 'Project Code *',
        'လုပ်ငန်းအမည် *': 'Project Name *',
        'လုပ်ငန်းအမျိုးအစား *': 'Work Category *',
        'အဆောက်အဦအမျိုးအစား *': 'Construction Type *',
        'Engineering အမျိုးအစား': 'Engineering Type',
        'အဆောက်အဦအရေအတွက်': 'Building Count',
        'အထပ်အရေအတွက်': 'Floors',
        'ဧရိယာအကျယ်အဝန်း': 'Area Size',
        'Area Unit': 'Area Unit',
        'ဝန်ကြီးဌာန / အဖွဲ့အစည်း *': 'Ministry / Organization *',
        'လိပ်မော်ကွက်': 'Address',
        'စီမံကိန်းအမည်': 'Project Name',
        'အစီအစဉ်အမည်': 'Plan Name',
        'ခွဲခန်းများ': 'Sections',
        'မှတ်တမ်းအသစ်': 'New Record',
        'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။ စာမျက်နှာကို ပြန်ဖွင့်ပြီး ထပ်မံကြိုးစားပါ။': 'The security verification failed. Refresh the page and try again.',
        'ကိန်းဂဏန်းအချက်အလက်များကို မှန်ကန်စွာ ဖြည့်သွင်းပါ။': 'Enter numeric information correctly.',
        'Longitude တန်ဖိုး မမှန်ကန်ပါ။': 'The Longitude value is invalid.',
        'Latitude တန်ဖိုး မမှန်ကန်ပါ။': 'The Latitude value is invalid.',
        'Database ထဲသို့ သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။': 'An error occurred while saving to the database.',
        'လုပ်ငန်းသိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။ အချက်အလက်များကို ပြန်လည်စစ်ဆေးပါ။': 'An error occurred while saving the project. Please review the information.',
        'လုပ်ငန်းကုဒ်ထပ်နေခြင်း သို့မဟုတ် Database ဆက်စပ်အချက်အလက် မမှန်ကန်ခြင်း ဖြစ်နိုင်ပါသည်။': 'The project code may be duplicated or related database information may be invalid.',
        'လုံခြုံရေးစစ်ဆေးမှု မအောင်မြင်ပါ။ ပြန်သွား၍ ထပ်မံကြိုးစားပါ။': 'Security verification failed. Go back and try again.',
        'မှန်ကန်မှု မရှိပါ': 'Invalid',
        'အုပ်စု': 'Group',
        'ခေါင်းစဉ်': 'Title',
        'အကြောင်းအရာ': 'Description',
        'ဖျက်ရန် သေချာပါသလား': 'Are you sure you want to delete?',
        'ဖျက်မည်': 'Delete',
        'မဖျက်တော့ပါ': 'Cancel',
        'ပြင်ဆင်ချက်သိမ်းဆည်းမည်': 'Save Changes',
        'ဒေတာမရှိပါ': 'No data available',
        'သိမ်းဆည်းပြီးပါပြီ': 'Saved successfully',
        'ပြင်ဆင်ပြီးပါပြီ': 'Updated successfully',
        'ဖျက်ပြီးပါပြီ': 'Deleted successfully',
        'အချက်အလက် စုစည်းမှု': 'Data Collection',
        'အချက်အလက် စိစစ်မှု': 'Data Verification',
        'သုံးသပ်ချက်နှင့် အစီရင်ခံစာ': 'Analysis & Reports',
        'ဆုံးဖြတ်ချက်နှင့် အစီအစဉ်': 'Decisions & Plans',
        'စစ်ဆေးမှုအသစ်': 'New Inspection',
        'စစ်ဆေးမှုအချက်အလက်': 'Inspection Information',
        'စစ်ဆေးသည့်ရက်စွဲ': 'Inspection Date',
        'စစ်ဆေးသူ': 'Inspector',
        'စစ်ဆေးမှုအခြေအနေ': 'Inspection Status',
        'မှတ်တမ်းဖန်တီးသည့်အချိန်': 'Created At',
        'Observation အရေအတွက်': 'Observation Count',
        'တွေ့ရှိချက်များနှင့် လုပ်ငန်းခွင်အခြေအနေများ': 'Observations and Site Conditions',
        'အကြံပြုချက်': 'Recommendation',
        'ပူးတွဲဖိုင်များ': 'Attachments',
        'နေ့စွဲ': 'Date',
        'တိုးတက်မှုမှတ်တမ်း': 'Progress Record',
        'တိုးတက်မှုရာခိုင်နှုန်း': 'Progress Percentage',
        'နောက်ဆုံးပြင်ဆင်မှု': 'Last Updated',
        'အစီရင်ခံစာ': 'Report',
        'အစီရင်ခံစာနှင့် အချက်အလက်သုံးသပ်ခြင်း': 'Report and Data Analysis',
        'REPORT & ANALYZE': 'REPORT & ANALYZE',
        'စီမံကိန်း': 'Project',
        'ရက်စွဲ': 'Date',
        'တိုးတက်မှု': 'Progress',
        'ဖော်ပြချက်': 'Description',
        'လုပ်ဆောင်ချက်': 'Action',
        'အသေးစိတ်': 'Details',
        'အခြေအနေအားလုံး': 'All Statuses',
        'စီမံကိန်းအားလုံး': 'All Projects',
        'စတင်ရက်စွဲ': 'From Date',
        'ပြီးဆုံးရက်စွဲ': 'To Date',
        'ဖြည့်စွက်အကြံပြုချက်': 'Additional Recommendation',
        'မူပိုင်ခွင့်': 'Copyright',
        'ရွေးချယ်နိုင်သော Project မရှိသေးပါ။': 'No selectable projects are available.'
    };

    function translateNode(node) {
        if (!node || node.nodeType !== Node.TEXT_NODE) return;
        const original = node.textContent;
        const trimmed = original.trim();
        if (!trimmed) return;
        if (translations[trimmed]) {
            node.textContent = original.replace(trimmed, translations[trimmed]);
            return;
        }
        let translated = original;
        Object.keys(translations).sort((a, b) => b.length - a.length).forEach(function (key) {
            if (key.length >= 3) {
                translated = translated.split(key).join(translations[key]);
            }
        });
        node.textContent = translated;
    }

    function translateTree(rootNode) {
        const walker = document.createTreeWalker(
            rootNode,
            NodeFilter.SHOW_TEXT,
            null,
            false
        );
        let node;
        while ((node = walker.nextNode())) translateNode(node);

        rootNode.queryAll = undefined;
        rootNode.querySelectorAll(
            '[placeholder], [title], [aria-label], option'
        ).forEach(function (element) {
            ['placeholder', 'title', 'aria-label'].forEach(function (attribute) {
                const value = element.getAttribute(attribute);
                if (value && translations[value]) {
                    element.setAttribute(attribute, translations[value]);
                }
            });
            if (element.tagName === 'OPTION') {
                const value = element.textContent.trim();
                if (translations[value]) {
                    element.textContent = translations[value];
                }
            }
        });
    }

    function applyTranslations() {
        translateTree(document.body);
        document.title = document.title.replace('လုပ်ငန်းများ', 'Projects')
            .replace('လုပ်ငန်းအသေးစိတ်', 'Project Details')
            .replace('Dashboard', 'Dashboard')
            .replace('ဆုံးဖြတ်ချက်', 'Decision')
            .replace('အစီရင်ခံစာနှင့် သုံးသပ်ချက်', 'Reports & Analysis');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyTranslations);
    } else {
        applyTranslations();
    }

    const observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    translateTree(node);
                } else if (node.nodeType === Node.TEXT_NODE) {
                    translateNode(node);
                }
            });
        });
    });

    if (document.body) {
        observer.observe(document.body, {
            childList: true,
            characterData: true,
            subtree: true
        });
    }
})();
