import os
import pymysql

# Connection credentials
host = "gateway01.ap-southeast-1.prod.alicloud.tidbcloud.com"
port = 4000
user = "wQnizeQXfKkjQKK.root"
password = "i1RPTceaGlhh2YO7"

# First connect without db to create it if we need to (though tidb serverless usually handles db creation via UI, let's try)
print("Connecting to TiDB...")
try:
    connection = pymysql.connect(
        host=host,
        port=port,
        user=user,
        password=password,
        ssl={"ssl_verify_cert": False, "ssl_verify_identity": False}
    )
    cursor = connection.cursor()
    
    # Read sql
    sql_path = r"c:\xampp\htdocs\main_project\database.sql"
    with open(sql_path, "r", encoding="utf-8") as f:
        sql_content = f.read()
    
    # Execute statements
    statements = sql_content.split(';')
    for statement in statements:
        if statement.strip():
            print(f"Executing: {statement.strip()[:50]}...")
            cursor.execute(statement)
    
    connection.commit()
    print("Database tables created successfully!")
    
except Exception as e:
    print(f"Error: {e}")
finally:
    if 'connection' in locals() and connection.open:
        cursor.close()
        connection.close()
