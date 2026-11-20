from django.db import migrations, models


class Migration(migrations.Migration):

    dependencies = [
        ('manufacturing', '0001_initial'),
    ]

    operations = [
        migrations.AlterField(
            model_name='batchmanufacturingrecord',
            name='status',
            field=models.CharField(choices=[('draft', 'Draft'), ('in_progress', 'In Progress'), ('qa_review', 'QA Review'), ('approved', 'Approved'), ('released', 'Released'), ('rejected', 'Rejected')], default='draft', max_length=20),
        ),
    ]
