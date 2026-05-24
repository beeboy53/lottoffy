import java.util.*;
public class test {

    public static void main(String[] args) {
        double studentScore;
        Scanner scanner = new Scanner(System.in);
        System.out.println("Enter a student Score: ");
        studentScore = scanner.nextDouble();

        if (studentScore >= 70){
            System.out.println("This student is in grade A");
        } else if (studentScore <70 && studentScore > 59) {
            System.out.println("This student is in grade B");
        } else if (studentScore <60 && studentScore > 49) {
            System.out.println("This student is in grade C");
        } else if (studentScore <50 && studentScore > 44) {
            System.out.println("This student is in grade D");
        } else if (studentScore < 45) {
            System.out.println("This student is in grade F");
        }

    }
}